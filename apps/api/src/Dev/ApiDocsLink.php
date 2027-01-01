<?php

declare(strict_types=1);

namespace App\Dev;

final class ApiDocsLink implements DevLink
{
    public function label(): string
    {
        return 'API';
    }

    public function path(): string
    {
        return '/api/docs';
    }

    public function icon(): DevLinkIcon
    {
        return DevLinkIcon::Api;
    }
}
