<?php

declare(strict_types=1);

namespace App\Security\External;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

// The provider answered, but its account opens none of ours yet.
final class ExternalLoginRefused extends AuthenticationException
{
    public const string LINK_NEEDED = 'link_needed';

    /**
     * @param array<string, string> $details
     */
    public function __construct(
        private readonly string $reason,
        private readonly int $status = Response::HTTP_CONFLICT,
        private readonly array $details = [],
    ) {
        parent::__construct($reason);
    }

    public function getMessageKey(): string
    {
        return $this->reason;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    /**
     * @return array<string, string>
     */
    public function getDetails(): array
    {
        return $this->details;
    }
}
