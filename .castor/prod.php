<?php

declare(strict_types=1);

namespace prod;

use Castor\Attribute\AsTask;

use function Castor\context;
use function Castor\run;

#[AsTask(name: 'isolate', description: 'On the server: cut this stack from the Internet, Caddy answers 503 to everyone')]
function isolate(): void
{
    switch_isolation('on');
}

#[AsTask(name: 'restore', description: 'On the server: open an isolated stack again')]
function restore(): void
{
    switch_isolation('off');
}

function switch_isolation(string $state): void
{
    run(['bash', 'docker/deploy/isolate.sh', $state], context: context()->withWorkingDirectory(\root()));
}
