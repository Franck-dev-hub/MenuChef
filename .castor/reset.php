<?php

declare(strict_types=1);

namespace reset;

use Castor\Attribute\AsOption;
use Castor\Attribute\AsTask;

use function Castor\io;

#[AsTask(name: 'database', description: 'Wipe the dev database, replay every migration and load the dev fixtures', aliases: ['reset'])]
function database(
    #[AsOption(description: 'Skip the confirmation')]
    bool $force = false,
): void {
    if (!$force && !io()->confirm('This wipes every table of the dev database. Continue?', false)) {
        return;
    }

    io()->section('Create the database if missing');
    \exec_in(\App::Backend, ['bin/console', 'doctrine:database:create', '--if-not-exists']);

    // Postgres cannot drop the database it is connected to.
    io()->section('Drop every table');
    \exec_in(\App::Backend, ['bin/console', 'doctrine:schema:drop', '--full-database', '--force']);

    io()->section('Run the migrations');
    \exec_in(\App::Backend, ['bin/console', 'doctrine:migrations:migrate', '--no-interaction', '--all-or-nothing']);
    \backend\fixtures();

    io()->success('The database is fresh.');
}
