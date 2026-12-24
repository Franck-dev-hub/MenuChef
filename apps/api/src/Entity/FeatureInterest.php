<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// Where an account saw a feature not built yet, and the page of its one answer: interested or not.
#[ORM\Entity]
#[ORM\Table(name: 'feature_interest')]
class FeatureInterest
{
    #[ORM\Column]
    private int $views = 1;

    // Null until the account answers.
    #[ORM\Column(nullable: true)]
    private ?bool $interested = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $answeredAt = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne(targetEntity: User::class)]
        #[ORM\JoinColumn(onDelete: 'CASCADE')]
        private User $user,
        #[ORM\Id]
        #[ORM\Column(length: 60)]
        private string $feature,
        #[ORM\Id]
        #[ORM\Column(length: 120)]
        private string $page,
    ) {
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getFeature(): string
    {
        return $this->feature;
    }

    public function getPage(): string
    {
        return $this->page;
    }

    public function getViews(): int
    {
        return $this->views;
    }

    public function isInterested(): ?bool
    {
        return $this->interested;
    }

    public function getAnsweredAt(): ?\DateTimeImmutable
    {
        return $this->answeredAt;
    }
}
