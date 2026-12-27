<?php

declare(strict_types=1);

namespace ci;

use Castor\Attribute\AsTask;

use function Castor\capture;
use function Castor\io;
use function Castor\run;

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

#[AsTask(name: 'all', description: 'Run every CI check, Docker builds included', aliases: ['ci'])]
function all(): void
{
    \lint\project();
    frontend();
    backend();
    docker();
}
