<?php

declare(strict_types=1);

namespace security;

use Castor\Attribute\AsTask;

use function Castor\io;

#[AsTask(name: 'backend', description: 'Audit PHP dependencies')]
function backend(): void
{
    io()->section('composer audit');
    \exec_in(\App::Backend, ['composer', 'audit']);
}

#[AsTask(name: 'frontend', description: 'Audit JS dependencies')]
function frontend(): void
{
    io()->section('pnpm audit');
    \exec_in(\App::Frontend, ['pnpm', 'audit']);
}

#[AsTask(name: 'all', description: 'Audit every dependency set')]
function all(): void
{
    backend();
    frontend();
}
