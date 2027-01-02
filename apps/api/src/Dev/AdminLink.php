<?php

declare(strict_types=1);

namespace App\Dev;

final class AdminLink implements DevLink
{
    public function label(): string
    {
        return 'Admin';
    }

    public function path(): string
    {
        return '/admin';
    }

    public function icon(): DevLinkIcon
    {
        return DevLinkIcon::Admin;
    }
}
