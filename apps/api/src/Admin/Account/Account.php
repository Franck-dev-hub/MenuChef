<?php

declare(strict_types=1);

namespace App\Admin\Account;

use App\Entity\User;

/**
 * An account with what its User row does not hold.
 */
final readonly class Account
{
    public function __construct(
        public User $user,
        public bool $twoFactor,
        public ?\DateTimeImmutable $deletionDue,
    ) {
    }

    public function isAdmin(): bool
    {
        return \in_array('ROLE_ADMIN', $this->user->getRoles(), true);
    }

    /**
     * @return non-empty-list<array{label: string, tone: string}>
     */
    public function badges(): array
    {
        $state = match (true) {
            $this->user->isSuspended() => ['label' => 'Suspended', 'tone' => 'danger'],
            !$this->user->isEmailVerified() => ['label' => 'Unverified', 'tone' => 'warning'],
            $this->deletionDue instanceof \DateTimeImmutable => ['label' => 'Deleted on '.$this->deletionDue->format('d/m/Y'), 'tone' => 'warning'],
            $this->user->isPaused() => ['label' => 'Paused', 'tone' => 'neutral'],
            default => null,
        };
        $admin = $this->isAdmin() ? ['label' => 'Admin', 'tone' => 'accent'] : null;
        $badges = array_values(array_filter([$admin, $state]));

        return [] === $badges ? [['label' => 'Active', 'tone' => 'success']] : $badges;
    }
}
