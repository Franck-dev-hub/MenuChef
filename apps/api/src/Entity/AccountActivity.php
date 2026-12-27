<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The days an account was used, for the dashboard's active accounts: one row per account and day.
 * Kept 13 months, and gone with the account.
 */
#[ORM\Entity]
#[ORM\Table(name: 'account_activity')]
#[ORM\Index(name: 'account_activity_first_at', columns: ['first_at'])]
class AccountActivity
{
    public const string RETENTION = '-13 months';

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        private \DateTimeImmutable $day,
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(onDelete: 'CASCADE')]
        private User $user,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $firstAt,
    ) {
    }

    public function getDay(): \DateTimeImmutable
    {
        return $this->day;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getFirstAt(): \DateTimeImmutable
    {
        return $this->firstAt;
    }
}
