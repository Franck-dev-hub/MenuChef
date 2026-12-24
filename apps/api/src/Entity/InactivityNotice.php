<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// The mail that warned an unused account of its deletion: the account goes a month later, unless used.
#[ORM\Entity]
#[ORM\Table(name: 'inactivity_notice')]
class InactivityNotice
{
    public const string GRACE = '+30 days';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $sentAt;

    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne]
        #[ORM\JoinColumn(onDelete: 'CASCADE')]
        private User $user,
    ) {
        $this->sentAt = new \DateTimeImmutable();
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getSentAt(): \DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function dueAt(): \DateTimeImmutable
    {
        return $this->sentAt->modify(self::GRACE);
    }
}
