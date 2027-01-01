<?php

declare(strict_types=1);

namespace App\Dev;

final class PhpMyAdminLink implements DevLink
{
    public function label(): string
    {
        return 'phpMyAdmin';
    }

    public function path(): string
    {
        return '/_dev/phpmyadmin/';
    }

    public function icon(): DevLinkIcon
    {
        return DevLinkIcon::Database;
    }
}
