<?php

declare(strict_types=1);

namespace App\Dev;

final class MatomoLink implements DevLink
{
    public function label(): string
    {
        return 'Matomo';
    }

    public function path(): string
    {
        return '/matomo/';
    }

    public function icon(): DevLinkIcon
    {
        return DevLinkIcon::Statistics;
    }
}
