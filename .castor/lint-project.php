<?php

declare(strict_types=1);

namespace lint;

use Castor\Attribute\AsTask;

use function Castor\capture;
use function Castor\context;
use function Castor\io;

const MAX_LINES = 300;
const SIZED_EXTENSIONS = ['ts', 'html', 'css', 'scss', 'php'];

#[AsTask(name: 'file-size', namespace: 'lint', description: 'Fail on a source file over 300 lines, unless .file-size-exceptions lists it')]
function file_size(): void
{
    io()->section('File size');
    $exceptions = file_size_exceptions();
    $failures = [];
    foreach (source_files(\root().'/apps') as $path => $file) {
        $limit = $exceptions[$path] ?? MAX_LINES;
        $lines = \count(file($file) ?: []);
        if ($lines > $limit) {
            $failures[] = \sprintf('%s: %d lines, %d at most', $path, $lines, $limit);
        }
    }
    if ([] !== $failures) {
        io()->listing($failures);

        throw new \RuntimeException('Split these files by screen block or responsibility, or list them in .file-size-exceptions.');
    }
    io()->success('Every source file fits.');
}

#[AsTask(name: 'imports', namespace: 'lint', description: 'Fail when a feature imports another feature, or core/ and shared/ import a feature')]
function imports(): void
{
    io()->section('Import direction');
    $app = \root().'/apps/frontend/src/app';
    $failures = [];
    foreach (source_files($app, ['ts']) as $path => $file) {
        foreach (relative_imports((string) file_get_contents($file)) as $import) {
            $target = normalise(\dirname($path).'/'.$import);
            $from = area($path);
            $to = area($target);
            $guarded = str_starts_with($from, 'features/') || \in_array($from, ['core', 'shared'], true);
            if ($guarded && str_starts_with($to, 'features/') && $to !== $from) {
                $failures[] = \sprintf('%s imports %s', $path, $target);
            }
        }
    }
    if ([] !== $failures) {
        io()->listing($failures);

        throw new \RuntimeException('Features may use core/ and shared/ only: move the shared part to shared/ or core/.');
    }
    io()->success('Imports flow one way.');
}

#[AsTask(name: 'php-version', namespace: 'lint', description: 'Check that .env and composer.json declare the same PHP version')]
function php_version(): void
{
    io()->section('PHP version');
    $env = \dotenv()['PHP_VERSION'] ?? null;
    $composer = json_decode((string) file_get_contents(\root().'/apps/api/composer.json'), true, flags: \JSON_THROW_ON_ERROR);
    $platform = substr((string) ($composer['config']['platform']['php'] ?? ''), 0, \strlen((string) $env));
    $require = ltrim((string) ($composer['require']['php'] ?? ''), '>=^~');
    if ($env !== $platform || $env !== $require) {
        throw new \RuntimeException(\sprintf('PHP versions differ: .env %s, composer.json require %s, platform %s.', $env, $require, $platform));
    }
    io()->success(\sprintf('PHP %s everywhere.', $env));
}

#[AsTask(name: 'local-versions', namespace: 'lint', description: 'Fail when .env.local pins another version than .env')]
function local_versions(): void
{
    io()->section('Versions in .env.local');
    // Compose reads .env.local over .env: a stale copy would keep the old version without a word.
    $env = (new \Symfony\Component\Dotenv\Dotenv())->parse((string) file_get_contents(\root().'/.env'));
    $failures = [];
    foreach (\dotenv('.env.local') as $key => $value) {
        if (str_ends_with($key, '_VERSION') && $value !== ($env[$key] ?? null)) {
            $failures[] = \sprintf('%s: .env.local %s, .env %s', $key, $value, $env[$key] ?? 'none');
        }
    }
    if ([] !== $failures) {
        io()->listing($failures);

        throw new \RuntimeException('Delete these lines from .env.local: .env holds every version.');
    }
    io()->success('.env.local pins no version.');
}

/**
 * Source files git would commit: generated and ignored files never count.
 *
 * @param list<string> $extensions
 *
 * @return array<string, string> path from the project root => absolute path
 */
function source_files(string $folder, array $extensions = SIZED_EXTENSIONS): array
{
    $relative = substr($folder, \strlen(\root()) + 1);
    $listed = capture(['git', 'ls-files', '--cached', '--others', '--exclude-standard', '--', $relative], context: context()->withWorkingDirectory(\root()));
    $files = [];
    foreach (array_filter(explode("\n", $listed)) as $path) {
        if (\in_array(pathinfo($path, \PATHINFO_EXTENSION), $extensions, true) && is_file(\root().'/'.$path)) {
            $files[$path] = \root().'/'.$path;
        }
    }
    ksort($files);

    return $files;
}

/**
 * @return array<string, int> path => line limit
 */
function file_size_exceptions(): array
{
    $file = \root().'/.file-size-exceptions';
    $exceptions = [];
    foreach (is_file($file) ? file($file) ?: [] : [] as $line) {
        $fields = preg_split('/\s+/', trim($line)) ?: [];
        if ('' !== $fields[0] && !str_starts_with($fields[0], '#')) {
            $exceptions[$fields[0]] = (int) ($fields[1] ?? \PHP_INT_MAX);
        }
    }

    return $exceptions;
}

/**
 * @return list<string>
 */
function relative_imports(string $source): array
{
    preg_match_all('/(?:from|import)\s*\(?\s*[\'"](\.{1,2}\/[^\'"]+)[\'"]/', $source, $matches);

    return $matches[1];
}

function normalise(string $path): string
{
    $parts = [];
    foreach (explode('/', $path) as $part) {
        if ('..' === $part) {
            array_pop($parts);
        } elseif ('.' !== $part && '' !== $part) {
            $parts[] = $part;
        }
    }

    return implode('/', $parts);
}

/**
 * "features/<name>" for a feature file, else its top folder under the app.
 */
function area(string $path): string
{
    $relative = preg_replace('#^.*?src/app/#', '', $path) ?? $path;
    $parts = explode('/', $relative);

    return 'features' === $parts[0] ? 'features/'.($parts[1] ?? '') : $parts[0];
}
