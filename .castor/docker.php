<?php

declare(strict_types=1);

namespace docker;

use Castor\Attribute\AsArgument;
use Castor\Attribute\AsTask;
use Castor\Exception\ProblemException;

use function Castor\capture;
use function Castor\context;
use function Castor\run;

#[AsTask(description: 'Starts the Docker stack, or one service and what it depends on, and waits until it is healthy', aliases: ['start'])]
function start(
    #[AsArgument(description: 'The service to start, the whole stack without it', autocomplete: 'stack_services')]
    ?string $service = null,
): void {
    run(['docker', 'compose', 'up', '-d', '--wait', ...service_arguments($service)]);
}

#[AsTask(description: 'Stops the Docker stack, or one service, keeping containers and data', aliases: ['stop'])]
function stop(
    #[AsArgument(description: 'The service to stop, the whole stack without it', autocomplete: 'stack_services')]
    ?string $service = null,
): void {
    run(['docker', 'compose', 'stop', ...service_arguments($service)]);
}

#[AsTask(description: 'Restarts the Docker stack, or one service', aliases: ['restart'])]
function restart(
    #[AsArgument(description: 'The service to restart, the whole stack without it', autocomplete: 'stack_services')]
    ?string $service = null,
): void {
    run(['docker', 'compose', 'restart', ...service_arguments($service)]);
}

#[AsTask(description: 'Opens a shell in a service container, the API by default', aliases: ['terminal'])]
function terminal(
    #[AsArgument(description: 'The service to enter', autocomplete: 'stack_services')]
    string $service = 'api',
): void {
    if ('' === capture(['docker', 'compose', 'ps', '--status', 'running', '--quiet', ...service_arguments($service)], onFailure: '')) {
        throw new ProblemException(\sprintf('The "%s" service is not running, run "castor start" first.', $service));
    }

    run(['docker', 'compose', 'exec', $service, 'sh'], context: context()->withTty());
}

#[AsTask(description: 'Builds the images and installs the PHP and npm dependencies', aliases: ['install'])]
function install(): void
{
    run(['docker', 'compose', 'build']);
    // --no-deps: installing must not start the database or the API.
    run(['docker', 'compose', 'run', '--rm', '--no-deps', 'api', 'composer', 'install', '--no-interaction']);
    run(['docker', 'compose', 'run', '--rm', '--no-deps', 'frontend', 'npm', 'ci']);
}
