<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * An account's TOTP: its own table, so that the User entity of a project needs no new column.
 */
#[ORM\Entity]
#[ORM\Table(name: 'two_factor')]
class TwoFactor
{
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $confirmedAt = null;

    // The last 30-second step accepted: a code seen once is refused, even within its window.
    #[ORM\Column]
    private int $lastStep = 0;

    /**
     * @var list<string> sha256 of each unused backup code
     */
    #[ORM\Column(type: Types::JSON)]
    private array $backupCodes = [];

    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne(targetEntity: User::class)]
        #[ORM\JoinColumn(onDelete: 'CASCADE')]
        private User $user,
        // Sealed with TOTP_KEY: a dump of the database alone cannot make codes.
        #[ORM\Column(type: Types::TEXT)]
        private string $secret,
    ) {
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getSecret(): string
    {
        return $this->secret;
    }

    public function isConfirmed(): bool
    {
        return $this->confirmedAt instanceof \DateTimeImmutable;
    }

    public function confirm(): void
    {
        $this->confirmedAt = new \DateTimeImmutable();
    }

    public function getLastStep(): int
    {
        return $this->lastStep;
    }

    public function useStep(int $step): void
    {
        $this->lastStep = $step;
    }

    /**
     * @return list<string>
     */
    public function getBackupCodes(): array
    {
        return $this->backupCodes;
    }

    /**
     * @param list<string> $hashes
     */
    public function setBackupCodes(array $hashes): void
    {
        $this->backupCodes = $hashes;
    }
}
