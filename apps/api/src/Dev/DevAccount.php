<?php

declare(strict_types=1);

namespace App\Dev;

final readonly class DevAccount
{
    public function __construct(
        public string $username,
        public bool $admin,
    ) {
    }
}
