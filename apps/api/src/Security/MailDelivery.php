<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

// The null transport drops every mail and reports a success: it must be told apart.
final readonly class MailDelivery
{
    public function __construct(#[Autowire(param: 'app.mailer_dsn')] private string $dsn)
    {
    }

    public function isOn(): bool
    {
        return !str_starts_with($this->dsn, 'null:');
    }
}
