<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// A deletion its owner asked for: the account stays paused until the date, and a login cancels it.
#[ORM\Entity]
#[ORM\Table(name: 'account_deletion')]
class AccountDeletion
{
    public const string DELAY = '+30 days';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dueAt;

    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne]
        #[ORM\JoinColumn(onDelete: 'CASCADE')]
        private User $user,
    ) {
        $this->dueAt = new \DateTimeImmutable(self::DELAY);
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getDueAt(): \DateTimeImmutable
    {
        return $this->dueAt;
    }
}
