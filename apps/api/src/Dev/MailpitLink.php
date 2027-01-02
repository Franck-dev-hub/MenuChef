<?php

declare(strict_types=1);

namespace App\Dev;

final class MailpitLink implements DevLink
{
    public function label(): string
    {
        return 'Mailpit';
    }

    public function path(): string
    {
        return '/_dev/mail/';
    }

    public function icon(): DevLinkIcon
    {
        return DevLinkIcon::Mail;
    }
}
