<?php

declare(strict_types=1);

namespace App\Security\External;

// What the provider answered, kept until the site or the app brings its code back.
final readonly class ExternalTicket
{
    public function __construct(
        public ExternalIdentity $identity,
        public bool $remember,
        public ?int $userId,
        public ?string $browser,
        public ?string $challenge,
    ) {
    }
}
