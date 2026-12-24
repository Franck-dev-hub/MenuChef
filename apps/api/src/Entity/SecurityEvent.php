<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// A failed login, a throttled one, a reset asked or done: what an attack or a lost account leaves.
#[ORM\Entity]
#[ORM\Table(name: 'security_event')]
#[ORM\Index(name: 'idx_security_event_at', columns: ['at'])]
class SecurityEvent
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $at;

    public function __construct(
        #[ORM\Column(length: 30)]
        private string $type,
        // As typed at login: it may name no account.
        #[ORM\Column(length: 180)]
        private string $email,
        #[ORM\Column(length: 45)]
        private string $ip,
    ) {
        $this->at = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAt(): \DateTimeImmutable
    {
        return $this->at;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getIp(): string
    {
        return $this->ip;
    }
}
