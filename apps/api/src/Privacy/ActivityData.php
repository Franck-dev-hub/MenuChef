<?php

declare(strict_types=1);

namespace App\Privacy;

use App\Entity\User;
use Doctrine\DBAL\Connection;

// The days the account opened the app, kept 13 months for the dashboard's active accounts.
final readonly class ActivityData implements PersonalData
{
    public function __construct(private Connection $connection)
    {
    }

    public function key(): string
    {
        return 'activity';
    }

    public function export(User $user): array
    {
        return $this->connection->fetchFirstColumn('SELECT day FROM account_activity WHERE user_id = ? ORDER BY day', [$user->getId()]);
    }
}
