<?php

declare(strict_types=1);

namespace backend;

use Castor\Attribute\AsRawTokens;
use Castor\Attribute\AsTask;

#[AsTask(name: 'migrate', description: 'Apply pending Doctrine migrations')]
function migrate(): void
{
    \exec_in(\App::Backend, [
        'bin/console', 'doctrine:migrations:migrate',
        '--no-interaction', '--all-or-nothing', '--allow-no-migration',
    ]);
}

#[AsTask(name: 'fixtures', description: 'Load the dev fixtures, the dev accounts among them, keeping the data')]
function fixtures(): void
{
    // The auth option brings the bundle, as a dev dependency: a project without it has nothing to load.
    if (!is_dir(\root().'/apps/api/vendor/doctrine/doctrine-fixtures-bundle')) {
        return;
    }

    \exec_in(\App::Backend, ['bin/console', 'doctrine:fixtures:load', '--append', '--no-interaction']);
}

#[AsTask(name: 'migrate-diff', description: 'Generate a migration from entity changes')]
function migrate_diff(): void
{
    \exec_in(\App::Backend, ['bin/console', 'doctrine:migrations:diff']);
}

/**
 * @param list<string> $arguments
 */
#[AsTask(name: 'composer', description: 'Run Composer in the backend, e.g. "castor backend:composer require foo/bar"')]
function composer(#[AsRawTokens] array $arguments): void
{
    \exec_in(\App::Backend, ['composer', ...$arguments]);
}

/**
 * @param list<string> $arguments
 */
#[AsTask(name: 'console', description: 'Run the Symfony console, e.g. "castor backend:console debug:router"', aliases: ['console'])]
function console(#[AsRawTokens] array $arguments): void
{
    \exec_in(\App::Backend, ['bin/console', ...$arguments]);
}
