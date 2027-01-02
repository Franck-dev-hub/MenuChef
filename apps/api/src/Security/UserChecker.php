<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\AccountDeletion;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

// After the password and the 2FA code: before them, a suspended account would tell anyone its email signed up.
final readonly class UserChecker implements UserCheckerInterface
{
    public const string EMAIL_UNVERIFIED = 'email_unverified';

    public function __construct(
        private RequestStack $requests,
        private EntityManagerInterface $entityManager,
        private SecurityLog $log,
    ) {
    }

    public function checkPreAuth(UserInterface $user): void
    {
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if (!$user instanceof User) {
            return;
        }
        if ($user->isSuspended()) {
            throw new CustomUserMessageAccountStatusException('account_suspended');
        }
        if (!$user->isEmailVerified()) {
            throw new CustomUserMessageAccountStatusException(self::EMAIL_UNVERIFIED);
        }
        if ($user->isPaused()) {
            // The owner paused it, or asked its deletion: the login asks first, then "resume" in its body undoes it.
            $deletion = $this->entityManager->find(AccountDeletion::class, $user);
            if (true !== $this->body()['resume']) {
                throw new CustomUserMessageAccountStatusException($deletion instanceof AccountDeletion ? 'account_deleting' : 'account_paused');
            }
            if ($deletion instanceof AccountDeletion) {
                $this->entityManager->remove($deletion);
            }
            $user->resume();
            $this->entityManager->flush();
            if ($deletion instanceof AccountDeletion) {
                $this->log->record(SecurityLog::DELETION_CANCELLED, $user->getEmail());
            }
        }
    }

    /**
     * @return array{resume: mixed}
     */
    private function body(): array
    {
        try {
            $body = $this->requests->getMainRequest()?->toArray() ?? [];
        } catch (\Throwable) {
            $body = [];
        }

        return ['resume' => $body['resume'] ?? null];
    }
}
