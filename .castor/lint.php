<?php

declare(strict_types=1);

namespace lint;

use Castor\Attribute\AsOption;
use Castor\Attribute\AsTask;

use function Castor\io;

#[AsTask(name: 'backend', description: 'Run every backend linter')]
function backend(
    #[AsOption(description: 'Apply the fixes')]
    bool $fix = false,
): void {
    io()->section('composer validate');
    \exec_in(\App::Backend, ['composer', 'validate', '--no-check-publish']);
    io()->section('Rector');
    \exec_in(\App::Backend, ['vendor/bin/rector', 'process', ...($fix ? [] : ['--dry-run'])]);
    io()->section('PHP CS Fixer');
    \exec_in(\App::Backend, ['vendor/bin/php-cs-fixer', 'fix', ...($fix ? [] : ['--dry-run', '--diff'])]);
    io()->section('PHPStan');
    \exec_in(\App::Backend, ['vendor/bin/phpstan', 'analyse', '--no-progress', '--memory-limit=1G']);
    io()->section('Symfony container');
    \exec_in(\App::Backend, ['bin/console', 'lint:container']);
    io()->section('Doctrine mapping');
    \exec_in(\App::Backend, ['bin/console', 'doctrine:schema:validate', '--skip-sync']);
}

#[AsTask(name: 'frontend', description: 'Run every frontend linter')]
function frontend(
    #[AsOption(description: 'Apply the fixes')]
    bool $fix = false,
): void {
    io()->section('ESLint');
    \exec_in(\App::Frontend, ['pnpm', 'exec', 'ng', 'lint', ...($fix ? ['--fix'] : [])]);
    io()->section('Prettier');
    \exec_in(\App::Frontend, ['pnpm', 'exec', 'prettier', $fix ? '--write' : '--check', 'src', 'public/i18n']);
    io()->section('TypeScript');
    \exec_in(\App::Frontend, ['pnpm', 'exec', 'tsc', '--noEmit', '-p', 'tsconfig.app.json']);
    io()->section('Translation keys');
    \exec_in(\App::Frontend, ['pnpm', 'exec', 'transloco-keys-manager', 'find', '--emit-error-on-extra-keys']);
    changelog();
}

#[AsTask(name: 'project', description: 'Run the checks that read the whole tree: owned files, versions, file size, imports')]
function project(): void
{
    owned();
    php_version();
    local_versions();
    file_size();
    imports();
}

#[AsTask(name: 'all', description: 'Run every linter', aliases: ['lint'])]
function all(
    #[AsOption(description: 'Apply the fixes')]
    bool $fix = false,
): void {
    project();
    backend($fix);
    frontend($fix);
}
