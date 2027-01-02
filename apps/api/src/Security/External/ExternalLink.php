<?php

declare(strict_types=1);

namespace App\Security\External;

use App\Entity\User;

// A link mailed to the owner of an account, to let an external login open it.
final readonly class ExternalLink
{
    private function __construct(
        public ExternalIdentity $identity,
        public int $userId,
        private string $state,
    ) {
    }

    public static function to(User $user, ExternalIdentity $identity): self
    {
        return new self($identity, (int) $user->getId(), self::stateOf($user));
    }

    // Dies with a new password, a new email or the end of every session.
    public function fits(User $user): bool
    {
        return $user->getId() === $this->userId && hash_equals($this->state, self::stateOf($user));
    }

    private static function stateOf(User $user): string
    {
        return hash('sha256', $user->getPassword().$user->getSessionStamp());
    }
}
