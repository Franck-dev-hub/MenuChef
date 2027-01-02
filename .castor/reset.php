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

    io()->section('Start from an empty database');
    \exec_as_owner(['bin/console', 'doctrine:database:drop', '--force', '--if-exists']);
    \exec_as_owner(['bin/console', 'doctrine:database:create']);

    io()->section('Run the migrations');
    \backend\migrate();
    \backend\fixtures();

    io()->success('The database is fresh.');
}
