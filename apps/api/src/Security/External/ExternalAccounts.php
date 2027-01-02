<?php

declare(strict_types=1);

namespace App\Security\External;

use App\Entity\ExternalLogin;
use App\Entity\User;
use App\Http\ClientNetwork;
use App\Repository\UserRepository;
use App\Security\AccountLanguage;
use App\Security\EmailRules;
use App\Security\FreeUsername;
use App\Security\MailDelivery;
use App\Security\SecurityLog;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

// For an outside account that opens none yet: the account with its address, or a new one.
final readonly class ExternalAccounts
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $users,
        private EmailRules $emails,
        private FreeUsername $usernames,
        private ExternalLogins $logins,
        private MailDelivery $delivery,
        private SecurityLog $log,
        private AccountLanguage $languages,
        private RateLimiterFactoryInterface $registrationLimiter,
    ) {
    }

    /**
     * @throws ExternalLoginRefused without a verified address, or with another login already there
     */
    public function sameEmail(ExternalIdentity $identity): ?User
    {
        $user = $this->users->findOneByEmail(self::emailOf($identity));
        if ($user instanceof User && isset($this->logins->of($user)[$identity->provider])) {
            throw new ExternalLoginRefused('already_linked');
        }

        return $user;
    }

    public function create(ExternalIdentity $identity, Request $request, mixed $language): User
    {
        $email = self::emailOf($identity);
        if (null !== $this->emails->check($email)) {
            throw new ExternalLoginRefused('no_verified_email');
        }
        // Without a password, only a mailed code can confirm its changes.
        if (!$this->delivery->isOn()) {
            throw new ExternalLoginRefused('mail_off', Response::HTTP_SERVICE_UNAVAILABLE);
        }
        if (!$this->registrationLimiter->create(ClientNetwork::of($request))->consume()->isAccepted()) {
            throw new ExternalLoginRefused('too_many_attempts', Response::HTTP_TOO_MANY_REQUESTS);
        }

        $user = new User($email, $this->usernames->from($email));
        $user->verifyEmail();
        $user->setLanguage($this->languages->known($language));
        $this->entityManager->persist($user);
        $this->entityManager->persist(new ExternalLogin($user, $identity->provider, $identity->subject, mb_substr($identity->name, 0, 180)));
        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            // Two sign-ups raced for the name: the next try finds another.
            throw new ExternalLoginRefused('unknown');
        }
        $this->log->record(SecurityLog::EXTERNAL_LOGIN_ADDED, $email);

        return $user;
    }

    /**
     * @return non-empty-string
     */
    private static function emailOf(ExternalIdentity $identity): string
    {
        $email = EmailRules::normalise($identity->verifiedEmail);

        return '' === $email ? throw new ExternalLoginRefused('no_verified_email') : $email;
    }
}
