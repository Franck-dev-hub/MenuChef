<?php

declare(strict_types=1);

namespace tests;

use Castor\Attribute\AsTask;

use function Castor\run;

#[AsTask(description: 'Runs the tests of the API and the front', aliases: ['test'])]
function test(): void
{
    run(['docker', 'compose', 'exec', 'api', 'vendor/bin/phpunit']);
    run(['docker', 'compose', 'exec', 'frontend', 'npm', 'run', 'test:unit']);
}
