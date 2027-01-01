<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;

/**
 * The rule of every screen that sets an email: sign-up and the email change.
 */
final readonly class EmailRules
{
    public function __construct(private UserRepository $users)
    {
    }

    public static function normalise(mixed $email): string
    {
        return mb_strtolower(trim(\is_string($email) ? $email : ''));
    }

    /**
     * Saying an email is taken tells who has an account: sign-up cannot work without it, and login does not.
     *
     * @return 'invalid'|'taken'|null
     */
    public function check(string $email): ?string
    {
        // A quoted local part may hold a separator, which hides a formula in the CSV export of the accounts.
        if (mb_strlen($email) > 180 || str_contains($email, '"') || false === filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            return 'invalid';
        }

        return $this->users->findOneByEmail($email) instanceof User ? 'taken' : null;
    }
}
