<?php

declare(strict_types=1);

namespace base;

use Castor\Attribute\AsOption;
use Castor\Attribute\AsTask;
use Tabularium\Starter\Generator;
use Tabularium\Starter\Lock;
use Tabularium\Starter\Manifests;
use Tabularium\Starter\Report;

use function Castor\capture;
use function Castor\io;
use function Castor\run;

const REPOSITORY = 'git@github.com:Franck-dev-hub/tabularium-starter.git';

#[AsTask(name: 'update', description: 'Rewrite the files the base owns from a tag of tabularium-starter')]
function update(
    #[AsOption(description: 'Tag of the base, e.g. v0.2.0. Defaults to the tag in .base.lock')]
    ?string $tag = null,
    #[AsOption(description: 'A local checkout of the base, instead of a tag')]
    ?string $source = null,
): void {
    [$base, $version] = fetch($tag, $source);
    // A fact the base added since: asked once, then kept in .base.lock.
    // Without a keyboard they stay unasked: an empty answer would never be asked again.
    $ask = stream_isatty(\STDIN) ? static fn (string $question): string => trim((string) io()->ask($question, '')) : null;
    $report = (new Generator($base, $version))->update(\root(), ask: $ask);
    show($report);
    install($report);
    io()->success(\sprintf('Base %s applied: review the git diff.', $version));
}

#[AsTask(name: 'upgrade', description: 'Align the framework versions of the manifests and .env on the base')]
function upgrade(
    #[AsOption(description: 'Tag of the base, e.g. v0.2.0. Defaults to the tag in .base.lock')]
    ?string $tag = null,
    #[AsOption(description: 'A local checkout of the base, instead of a tag')]
    ?string $source = null,
): void {
    [$base, $version] = fetch($tag, $source);
    $catalogue = (new Generator($base, $version))->catalogue();
    $options = $catalogue->resolve(Lock::read(\root())->answers->options);
    $changes = (new Manifests())->upgrade($base.'/core/seed', \root(), array_map($catalogue->get(...), $options));
    if ([] === $changes) {
        io()->success('The manifests already follow the base.');

        return;
    }
    io()->listing($changes);
    if (\Runtime::Host === \runtime()) {
        \exec_in(\App::Backend, ['composer', 'update', '--no-interaction', '--with-all-dependencies']);
        \exec_in(\App::Frontend, ['pnpm', 'install']);
    }
    io()->success('Manifests upgraded: rebuild the images with "castor build", then review the git diff.');
}

/**
 * @return array{string, string} folder of the base, version
 */
function fetch(?string $tag, ?string $source): array
{
    $source ??= getenv('TABULARIUM_SOURCE') ?: null;
    if (null !== $source) {
        $version = trim(capture(['git', 'describe', '--tags', '--always', '--dirty'], context: \Castor\context()->withWorkingDirectory($source)->withAllowFailure())) ?: 'local';
        load($source);

        return [$source, $version];
    }

    $tag ??= Lock::readVersion(\root());
    if (1 !== preg_match('/^v\d+\.\d+\.\d+(-[a-z0-9.]+)?$/', $tag)) {
        throw new \RuntimeException(\sprintf('The base version "%s" is not a release tag: pass --tag=vX.Y.Z or --source=<folder>.', $tag));
    }
    $cache = (getenv('XDG_CACHE_HOME') ?: getenv('HOME').'/.cache').'/tabularium-starter/'.$tag;
    if (!is_dir($cache)) {
        run(['git', 'clone', '--quiet', '--depth', '1', '--branch', $tag, getenv('TABULARIUM_REPOSITORY') ?: REPOSITORY, $cache]);
    }
    load($cache);

    return [$cache, $tag];
}

function load(string $base): void
{
    if (!class_exists(Generator::class)) {
        require $base.'/src/autoload.php';
    }
}

function show(Report $report): void
{
    foreach ([['Written', $report->written], ['Deleted', $report->deleted]] as [$title, $paths]) {
        if ([] !== $paths) {
            io()->section($title);
            io()->listing($paths);
        }
    }
}

function install(Report $report): void
{
    if ([] !== $report->added['env']) {
        io()->note('New .env keys: '.implode(', ', $report->added['env']));
    }
    if ([] === $report->added['composer'] && [] === $report->added['pnpm']) {
        return;
    }
    if (\Runtime::Host !== \runtime() || '' === trim(capture(['docker', 'compose', 'ls', '-q', '--filter', 'name='.\dotenv()['PROJECT_NAME']]))) {
        io()->warning('New packages are in the manifests: start the stack, then run "castor setup:backend" and "castor setup:frontend".');

        return;
    }
    if ([] !== $report->added['composer']) {
        \exec_in(\App::Backend, ['composer', 'update', '--no-interaction', '--with-dependencies', ...$report->added['composer']]);
    }
    if ([] !== $report->added['pnpm']) {
        \exec_in(\App::Frontend, ['pnpm', 'install']);
    }
}
