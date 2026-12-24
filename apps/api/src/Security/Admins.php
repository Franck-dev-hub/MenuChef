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

    public function isLast(User $user): bool
    {
        return \in_array('ROLE_ADMIN', $user->getRoles(), true) && 1 >= $this->count();
    }

    public function count(): int
    {
        // Roles are a JSON list: its text holds the quoted role.
        $count = $this->connection->fetchOne("SELECT COUNT(*) FROM app_user WHERE roles::text LIKE '%\"ROLE_ADMIN\"%'");

        return is_numeric($count) ? (int) $count : 0;
    }
}
