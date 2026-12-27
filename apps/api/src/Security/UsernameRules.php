<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;

/**
 * The rule of every screen that sets a username: sign-up and the username change.
 */
final readonly class UsernameRules
{
    // No @: a login with one is read as an email.
    private const string PATTERN = '/^[a-z0-9._-]{3,30}$/';

    public function __construct(private UserRepository $users)
    {
    }

    public static function normalise(mixed $username): string
    {
        return mb_strtolower(trim(\is_string($username) ? $username : ''));
    }

    /**
     * @return 'invalid'|'taken'|null
     */
    public function check(string $username): ?string
    {
        if (1 !== preg_match(self::PATTERN, $username)) {
            return 'invalid';
        }

        return $this->users->findOneByUsername($username) instanceof User ? 'taken' : null;
    }
}
