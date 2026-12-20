<?php

declare(strict_types=1);

namespace tests;

use Castor\Attribute\AsOption;
use Castor\Attribute\AsTask;

use function Castor\io;

#[AsTask(name: 'backend', description: 'Run PHPUnit', aliases: ['phpunit'])]
function backend(): void
{
    io()->section('PHPUnit');
    // TestDox for humans, compact dots for CI logs.
    $options = \Runtime::Ci === \runtime() ? [] : ['--testdox'];
    \exec_in(\App::Backend, ['bin/console', 'doctrine:database:create', '--if-not-exists', '--env=test']);
    \exec_in(\App::Backend, ['bin/console', 'doctrine:migrations:migrate', '--no-interaction', '--allow-no-migration', '--env=test']);
    \exec_in(\App::Backend, ['php', 'bin/phpunit', ...$options]);
}

#[AsTask(name: 'infection', namespace: 'tests:backend', description: 'Run mutation testing (Infection)', aliases: ['infection'])]
function infection(
    #[AsOption(description: 'CI only: mutate the lines changed since this git ref, e.g. origin/main')]
    ?string $diffBase = null,
): void {
    // The dev container mounts apps/ only: it has no .git to diff.
    if (null !== $diffBase && \Runtime::Ci !== \runtime()) {
        throw new \RuntimeException('--diff-base needs the git repository, available in CI only.');
    }

    io()->section('Infection');
    // A diff without a mutable line would score 0% and fail.
    $diffOptions = null !== $diffBase
        ? ['--git-diff-lines', '--git-diff-base='.$diffBase, '--ignore-msi-with-no-mutations']
        : [];
    \exec_in(\App::Backend, ['vendor/bin/infection', '--threads=max', '--show-mutations', ...$diffOptions]);
}

#[AsTask(name: 'frontend', description: 'Run the frontend unit tests (Vitest)', aliases: ['vitest'])]
function frontend(): void
{
    io()->section('Vitest');
    \exec_in(\App::Frontend, ['pnpm', 'exec', 'ng', 'test', '--watch=false']);
}

#[AsTask(name: 'all', description: 'Run every test suite', aliases: ['tests'])]
function all(): void
{
    backend();
    frontend();
}
