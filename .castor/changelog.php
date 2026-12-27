<?php

declare(strict_types=1);

namespace changelog;

use Castor\Attribute\AsArgument;
use Castor\Attribute\AsTask;

use function Castor\io;

// One file per release, kept forever: the app shows the notes of every version it skipped.
const FOLDER = 'apps/frontend/public/changelog';
const VERSION = '/^\d+\.\d+\.\d+$/';

#[AsTask(name: 'new', namespace: 'changelog', description: 'Start the notes of a release, in every language of the app')]
function new_release(
    #[AsArgument(description: 'Version, such as 1.2.0')]
    string $version,
): void {
    if (1 !== preg_match(VERSION, $version)) {
        throw new \InvalidArgumentException(\sprintf('"%s" is not a version such as 1.2.0.', $version));
    }
    $file = file_path($version);
    if (is_file($file)) {
        throw new \RuntimeException(\sprintf('%s already exists.', $file));
    }
    write($file, ['date' => date('Y-m-d'), 'notes' => array_fill_keys(languages(), [''])]);
    $index = array_values(array_unique([...versions(), $version]));
    usort($index, static fn (string $a, string $b): int => version_compare($b, $a));
    write(\root().'/'.FOLDER.'/index.json', $index);
    io()->success(\sprintf('Write the notes of %s in %s, one line per change, for the users.', $version, $file));
}

/**
 * @return list<string>
 */
function versions(): array
{
    $index = json_decode((string) @file_get_contents(\root().'/'.FOLDER.'/index.json'), true);

    return \is_array($index) ? array_values(array_filter($index, \is_string(...))) : [];
}

/**
 * The languages of the app, from its top-level translation files.
 *
 * @return list<string>
 */
function languages(): array
{
    $files = glob(\root().'/apps/frontend/public/i18n/*.json') ?: [];

    return array_map(static fn (string $file): string => basename($file, '.json'), $files);
}

function file_path(string $version): string
{
    return \root().'/'.FOLDER.'/'.$version.'.json';
}

function write(string $file, mixed $data): void
{
    file_put_contents($file, json_encode($data, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE)."\n");
}
