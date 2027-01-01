<?php

declare(strict_types=1);

namespace App\Security\External;

use App\Entity\ExternalLogin;
use App\Entity\User;
use App\Security\IdentityCheck;
use App\Security\SecurityLog;
use App\Security\SecurityMails;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

// The outside accounts that open each of ours: each change is logged, and mailed to the owner.
final readonly class ExternalLogins
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ExternalProviders $providers,
        private SecurityLog $log,
        private SecurityMails $mails,
    ) {
    }

    public function ownerOf(ExternalIdentity $identity): ?User
    {
        return $this->entityManager->getRepository(ExternalLogin::class)
            ->findOneBy(['provider' => $identity->provider, 'subject' => $identity->subject])?->getUser();
    }

    /**
     * @return array<string, ExternalLogin> by provider
     */
    public function of(User $user): array
    {
        $logins = [];
        foreach ($this->entityManager->getRepository(ExternalLogin::class)->findBy(['user' => $user], ['provider' => 'ASC']) as $login) {
            $logins[$login->getProvider()] = $login;
        }

        return $logins;
    }

    public function add(User $user, ExternalIdentity $identity): void
    {
        $this->entityManager->persist(new ExternalLogin($user, $identity->provider, $identity->subject, mb_substr($identity->name, 0, 180)));
        $this->entityManager->flush();
        $this->log->record(SecurityLog::EXTERNAL_LOGIN_ADDED, $user->getEmail());
        $this->mails->externalLoginAdded($user, $this->providers->label($identity->provider));
    }

    // False for the last way in. Locked: two removals at once could each count the other's.
    public function remove(User $user, string $provider): bool
    {
        $removed = $this->entityManager->wrapInTransaction(function () use ($user, $provider): bool {
            $this->entityManager->lock($user, LockMode::PESSIMISTIC_WRITE);
            $logins = $this->of($user);
            if (!isset($logins[$provider]) || (1 === \count($logins) && !IdentityCheck::hasPassword($user))) {
                return false;
            }
            $this->entityManager->remove($logins[$provider]);

            return true;
        });
        if ($removed) {
            $this->announceRemoved($user, $provider);
        }

        return $removed;
    }

    /**
     * Every one of them, for a password chosen by the owner to replace: the caller flushes, then announces each.
     *
     * @return list<string> their providers
     */
    public function clear(User $user): array
    {
        $logins = $this->of($user);
        foreach ($logins as $login) {
            $this->entityManager->remove($login);
        }

        return array_keys($logins);
    }

    public function announceRemoved(User $user, string ...$providers): void
    {
        foreach ($providers as $provider) {
            $this->log->record(SecurityLog::EXTERNAL_LOGIN_REMOVED, $user->getEmail());
            $this->mails->externalLoginRemoved($user, $this->providers->label($provider));
        }
    }
}
