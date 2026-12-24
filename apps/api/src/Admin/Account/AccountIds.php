<?php

declare(strict_types=1);

namespace App\Admin\Account;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Twig\Attribute\AsTwigFunction;

/**
 * Finds the accounts behind the names of a log, to link them.
 */
final readonly class AccountIds
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * @param iterable<string> $names emails or usernames: the security log keeps what was typed at login
     *
     * @return array<array-key, int> by lowercase name, without those that name no account
     */
    #[AsTwigFunction('admin_account_ids')]
    public function of(iterable $names): array
    {
        $names = array_values(array_unique(array_map(mb_strtolower(...), [...$names])));
        if ([] === $names) {
            return [];
        }
        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, LOWER(email) AS email, LOWER(username) AS username FROM app_user WHERE LOWER(email) IN (:names) OR LOWER(username) IN (:names)',
            ['names' => $names],
            ['names' => ArrayParameterType::STRING],
        );
        $ids = [];
        foreach ($rows as ['id' => $id, 'email' => $email, 'username' => $username]) {
            if (\is_int($id) && \is_string($email) && \is_string($username)) {
                $ids[$email] = $ids[$username] = $id;
            }
        }

        return $ids;
    }
}
