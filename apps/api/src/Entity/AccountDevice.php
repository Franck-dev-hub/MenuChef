<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// A browser or an app that signed in to an account: listed in its settings, never its IP.
#[ORM\Entity]
#[ORM\Table(name: 'account_device')]
#[ORM\UniqueConstraint(name: 'account_device_key', columns: ['user_id', 'device_key'])]
#[ORM\Index(name: 'account_device_last_seen_at', columns: ['last_seen_at'])]
class AccountDevice
{
    public const string WEB = 'web';
    public const string APP = 'app';
    // As the remember-me cookie and the app token: a device unseen for longer is signed out anyway.
    public const string RETENTION = '-30 days';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $lastSeenAt;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private User $user,
        // A hash of the device cookie or of the app token, never the value itself.
        #[ORM\Column(name: 'device_key', length: 64)]
        private string $key,
        #[ORM\Column(length: 8)]
        private string $kind,
        // "Firefox", "Chrome": null for an app.
        #[ORM\Column(length: 20, nullable: true)]
        private ?string $browser,
        // "Linux", "Android": null when the user agent names none.
        #[ORM\Column(length: 20, nullable: true)]
        private ?string $system,
    ) {
        $this->createdAt = new \DateTimeImmutable();
        $this->lastSeenAt = $this->createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getKind(): string
    {
        return $this->kind;
    }

    public function getBrowser(): ?string
    {
        return $this->browser;
    }

    public function getSystem(): ?string
    {
        return $this->system;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getLastSeenAt(): \DateTimeImmutable
    {
        return $this->lastSeenAt;
    }

    public function see(): void
    {
        $this->lastSeenAt = new \DateTimeImmutable();
    }
}
