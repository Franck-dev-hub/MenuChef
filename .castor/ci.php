<?php

declare(strict_types=1);

namespace ci;

use Castor\Attribute\AsOption;
use Castor\Attribute\AsTask;

use function Castor\capture;
use function Castor\io;
use function Castor\run;

// In seconds. A slower CI ends up bypassed.
const TIME_LIMIT = 120;

const IMAGES = [
    'api' => ['docker/Dockerfile', 'frankenphp_release'],
    'frontend' => ['docker/frontend/Dockerfile', null],
];

#[AsTask(name: 'backend', description: 'Run the backend CI checks: lint, security, PHPUnit')]
function backend(): void
{
    \lint\backend();
    \security\backend();
    \tests\backend();
    io()->success('Backend CI checks passed.');
}

#[AsTask(name: 'frontend', description: 'Run the frontend CI checks: lint, security, Vitest')]
function frontend(): void
{
    \lint\frontend();
    \security\frontend();
    \tests\frontend();
    io()->success('Frontend CI checks passed.');
}

#[AsTask(name: 'docker', description: 'Build the release images from the git tree, as the CI does')]
function docker(): void
{
    if (\Runtime::Host !== \runtime()) {
        throw new \RuntimeException('This task builds Docker images: run it on the host.');
    }

    $env = \dotenv();
    $args = [];
    foreach ($env as $name => $value) {
        if (1 === preg_match('/_(VERSION|DIGEST)$/', $name) || 'PHP_EXTENSIONS' === $name) {
            array_push($args, '--build-arg', $name.'='.$value);
        }
    }
    array_push($args, '--build-arg', 'USER='.$env['PROJECT_NAME']);

    $tree = tree();
    foreach (IMAGES as $name => [$file, $target]) {
        io()->section('Docker build ('.$name.')');
        $command = ['docker', 'build', '-f', $file, ...$args, ...(null === $target ? [] : ['--target', $target]), '-t', $env['PROJECT_NAME'].'/'.$name.':local'];
        if (null !== $tree) {
            run(\sprintf('git archive %s | %s -', $tree, implode(' ', array_map(escapeshellarg(...), $command))));
        } else {
            run([...$command, '.']);
        }
    }

    io()->success('Docker images built.');
}

// The working tree as the CI would check it out: a local context holds gitignored files, which can hide a broken build.
function tree(): ?string
{
    // A file, not a folder, in a git worktree.
    if (!file_exists(\root().'/.git')) {
        return null;
    }
    // A scratch index: new files are in the tree, and nothing gets staged.
    $index = sys_get_temp_dir().'/index-'.bin2hex(random_bytes(6));
    $current = trim(capture(['git', 'rev-parse', '--path-format=absolute', '--git-path', 'index']));
    if (is_file($current)) {
        copy($current, $index);
    }
    $context = \Castor\context()->withEnvironment(['GIT_INDEX_FILE' => $index]);
    try {
        run(['git', 'add', '--all'], context: $context);

        return trim(capture(['git', 'write-tree'], context: $context));
    } finally {
        @unlink($index);
    }
}

#[AsTask(name: 'light', description: 'Run the checks of a push: lint, security, unit tests and the main browser tests, in 2 minutes at most', aliases: ['ci'])]
function light(
    #[AsOption(description: 'Accept a run over the time limit, on a stack that just started')]
    bool $noLimit = false,
): void {
    $start = microtime(true);
    $steps = ['project' => \lint\project(...), 'frontend' => frontend(...), 'backend' => backend(...)];
    // The playwright option brings it.
    if (\function_exists('tests\main_e2e')) {
        $steps['browser'] = \tests\main_e2e(...);
    }
    // The preprod option brings it.
    if (\function_exists('tests\preprod_gate')) {
        $steps['preprod'] = \tests\preprod_gate(...);
    }
    $rows = [];
    foreach ($steps as $name => $step) {
        $stepStart = microtime(true);
        $step();
        $rows[] = [$name, \sprintf('%d s', microtime(true) - $stepStart)];
    }

    $seconds = (int) (microtime(true) - $start);
    io()->table(['Step', 'Time'], $rows);
    if (!$noLimit && $seconds > TIME_LIMIT) {
        throw new \RuntimeException(\sprintf('The checks pass but took %d s, over the limit of %d s: speed up the slowest step, or leave its test to "castor ci:full".', $seconds, TIME_LIMIT));
    }
    io()->success(\sprintf('CI checks passed in %d s.', $seconds));
}

#[AsTask(name: 'full', description: 'Run every check, before a release: the light ones, the image builds and every browser test')]
function full(): void
{
    \lint\project();
    frontend();
    backend();
    docker();
    if (\function_exists('tests\preprod_gate')) {
        \tests\preprod_gate();
    }
    if (\function_exists('tests\e2e')) {
        \tests\e2e();
    }
    io()->success('Every check passed.');
}
