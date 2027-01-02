<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// An outside account that opens one of ours, one per provider.
#[ORM\Entity]
#[ORM\Table(name: 'external_login')]
#[ORM\UniqueConstraint(name: 'external_login_subject', columns: ['provider', 'subject'])]
#[ORM\UniqueConstraint(name: 'external_login_provider', columns: ['user_id', 'provider'])]
class ExternalLogin
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private User $user,
        #[ORM\Column(length: 20)]
        private string $provider,
        // The provider's own id: an address may change hands, this never does.
        #[ORM\Column(length: 255)]
        private string $subject,
        // As it was on the day of the link, only for its owner to tell their accounts apart.
        #[ORM\Column(length: 180)]
        private string $name,
    ) {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
