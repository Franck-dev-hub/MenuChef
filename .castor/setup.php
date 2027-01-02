<?php

declare(strict_types=1);

namespace setup;

use Castor\Attribute\AsTask;

use function Castor\fs;
use function Castor\io;
use function Castor\run;

#[AsTask(name: 'env', description: 'Write the gitignored .env.local with random dev secrets, and enable the git hooks')]
function env(): void
{
    // A file, not a folder, in a git worktree.
    if (file_exists(\root().'/.git')) {
        run(['git', 'config', 'core.hooksPath', '.githooks']);
    }

    $file = \root().'/.env.local';
    $local = is_file($file) ? (string) file_get_contents($file) : '';
    $missing = [];
    if (!is_file($file)) {
        // Not getmyuid(): it gives the owner of the castor binary, root when it is installed for everyone.
        $missing['PROJECT_USER_ID'] = (string) posix_getuid();
        $missing['PROJECT_GROUP_ID'] = (string) posix_getgid();
    }
    // Every "change-me" of .env is a secret: an option turned on later gets its own on the next run.
    preg_match_all('/^([A-Z0-9_]+)=change-me$/m', (string) file_get_contents(\root().'/.env'), $secrets);
    foreach ($secrets[1] as $key) {
        if (!preg_match('/^'.$key.'=/m', $local)) {
            $missing[$key] = bin2hex(random_bytes(24));
        }
    }

    if ([] === $missing) {
        io()->note('.env.local already holds every dev secret.');

        return;
    }
    $lines = array_map(static fn (string $key, string $value): string => $key.'='.$value, array_keys($missing), $missing);
    fs()->appendToFile($file, ('' === $local || str_ends_with($local, "\n") ? '' : "\n").implode("\n", $lines)."\n");

    io()->success('.env.local ready (dev secrets).');
}

#[AsTask(name: 'backend', description: 'Install PHP dependencies')]
function backend(): void
{
    \exec_in(\App::Backend, ['composer', 'install', '--no-interaction', '--prefer-dist']);
}

#[AsTask(name: 'frontend', description: 'Install JS dependencies')]
function frontend(): void
{
    \exec_in(\App::Frontend, ['pnpm', 'install']);
}

#[AsTask(name: 'all', description: 'Set up the project from a fresh clone: secrets, stack, dependencies, database, dev accounts', aliases: ['setup'])]
function all(): void
{
    env();
    \docker\build();
    backend();
    \backend\migrate();
    \backend\fixtures();
    io()->success('The project is ready.');
}
