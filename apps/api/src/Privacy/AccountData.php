<?php

declare(strict_types=1);

namespace App\Privacy;

use App\Entity\AccountDeletion;
use App\Entity\User;
use App\Security\TwoFactor\TwoFactorCodes;
use Doctrine\ORM\EntityManagerInterface;

final readonly class AccountData implements PersonalData
{
    public function __construct(
        private TwoFactorCodes $codes,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function key(): string
    {
        return 'account';
    }

    public function export(User $user): array
    {
        return [
            'email' => $user->getEmail(),
            'username' => $user->getUsername(),
            'roles' => $user->getRoles(),
            'createdAt' => $user->getCreatedAt()->format(\DATE_ATOM),
            'emailVerifiedAt' => $user->getEmailVerifiedAt()?->format(\DATE_ATOM),
            'lastLoginAt' => $user->getLastLoginAt()?->format(\DATE_ATOM),
            'suspendedAt' => $user->getSuspendedAt()?->format(\DATE_ATOM),
            'pausedAt' => $user->getPausedAt()?->format(\DATE_ATOM),
            'deletionDueAt' => $this->entityManager->find(AccountDeletion::class, $user)?->getDueAt()->format(\DATE_ATOM),
            'avatarHue' => $user->getAvatarHue(),
            'language' => $user->getLanguage(),
            // Whether it is on only: the secret and the backup codes would open the account.
            'twoFactor' => $this->codes->isOn($user),
        ];
    }
}
