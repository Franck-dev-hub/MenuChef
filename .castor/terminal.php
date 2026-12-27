<?php

declare(strict_types=1);

namespace terminal;

use Castor\Attribute\AsTask;

#[AsTask(name: 'backend', description: 'Open a shell in the api container', aliases: ['terminal:api'])]
function backend(): void
{
    \docker\terminal('api');
}

#[AsTask(name: 'frontend', description: 'Open a shell in the frontend container')]
function frontend(): void
{
    \docker\terminal('frontend');
}

#[AsTask(name: 'database', description: 'Open a shell in the Postgres container')]
function database(): void
{
    \docker\terminal('database');
}

#[AsTask(name: 'caddy', description: 'Open a shell in the proxy container')]
function caddy(): void
{
    \docker\terminal('caddy');
}
