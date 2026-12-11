<?php

declare(strict_types=1);

use Castor\Exception\ProblemException;

use function Castor\capture;

/**
 * @return list<string>
 */
function stack_services(): array
{
    $services = array_filter(explode("\n", capture(['docker', 'compose', 'config', '--services'], onFailure: '')));
    sort($services);

    return $services;
}

/**
 * @return list<string>
 */
function service_arguments(?string $service): array
{
    if (null === $service) {
        return [];
    }

    $services = stack_services();

    // docker compose stop ignores an unknown service and exits with 0.
    if (!in_array($service, $services, true)) {
        throw new ProblemException(sprintf('Unknown service "%s", expected one of: %s.', $service, implode(', ', $services)));
    }

    return [$service];
}
