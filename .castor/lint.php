<?php

declare(strict_types=1);

namespace lint;

use Castor\Attribute\AsTask;

use function Castor\run;

#[AsTask(description: 'Checks the API, the front and the docs, without changing any file', aliases: ['lint'])]
function lint(): void
{
    run(['docker', 'compose', 'exec', 'api', 'vendor/bin/php-cs-fixer', 'check']);
    run(['docker', 'compose', 'exec', 'api', 'vendor/bin/phpstan', 'analyse']);
    run(['docker', 'compose', 'exec', 'frontend', 'npm', 'run', 'lint']);
    run(['docker', 'compose', 'exec', 'frontend', 'npm', 'run', 'format:check']);
    run(['docker', 'compose', 'exec', 'frontend', 'npm', 'run', 'type-check']);
    run(['docker', 'run', '--rm', '-v', \dirname(__DIR__).':/app', '-w', '/app', 'php:8.4-cli', 'php', 'tools/check-docs.php']);
}
