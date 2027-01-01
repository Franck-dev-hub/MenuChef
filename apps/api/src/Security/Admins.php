<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Doctrine\DBAL\Connection;

// The back office needs one admin left: the last one can neither leave nor be purged.
final readonly class Admins
{
    public function __construct(private Connection $connection)
    {
    }

    public static function has(User $user): bool
    {
        return \in_array('ROLE_ADMIN', $user->getRoles(), true);
    }

    // Only for an account with 2FA on: the callers refuse the others.
    public static function promote(User $user): void
    {
        $user->setRoles([...self::otherRoles($user), 'ROLE_ADMIN']);
    }

    public static function demote(User $user): void
    {
        $user->setRoles(self::otherRoles($user));
    }

    public function isLast(User $user): bool
    {
        return self::has($user) && 1 >= $this->count();
    }

    public function count(): int
    {
        $count = $this->connection->fetchOne("SELECT COUNT(*) FROM app_user WHERE JSON_CONTAINS(roles, '\"ROLE_ADMIN\"')");

        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * A role of the project's own stays, and ROLE_USER is never stored.
     *
     * @return list<string>
     */
    private static function otherRoles(User $user): array
    {
        return array_values(array_diff($user->getRoles(), ['ROLE_USER', 'ROLE_ADMIN']));
    }
}
