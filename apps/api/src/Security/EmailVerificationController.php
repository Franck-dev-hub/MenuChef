<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Http\ClientNetwork;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;

#[Route('/api/auth/email')]
final readonly class EmailVerificationController
{
    public function __construct(
        private UserRepository $users,
        private LoginUserProvider $logins,
        private EntityManagerInterface $entityManager,
        private EmailVerificationLinks $links,
        private MailDelivery $delivery,
        private SecurityLog $log,
        private LoggerInterface $logger,
        private RateLimiterFactoryInterface $verificationMailLimiter,
    ) {
    }

    // Changes nothing: a mail scanner opens links, only the button of the page may confirm.
    #[Route('/verify/check', name: 'account_email_verify_check', methods: ['POST'])]
    public function check(Request $request): JsonResponse
    {
        $user = $this->accountOf($request);

        return $user instanceof User
            ? new JsonResponse(['username' => $user->getUsername(), 'verified' => $user->isEmailVerified()])
            : self::invalidLink();
    }

    // A second click on a valid link succeeds too, and signs no one in.
    #[Route('/verify', name: 'account_email_verify', methods: ['POST'])]
    public function verify(Request $request): JsonResponse
    {
        $user = $this->accountOf($request);
        if (!$user instanceof User) {
            return self::invalidLink();
        }
        if (!$user->isEmailVerified()) {
            $user->verifyEmail();
            $this->entityManager->flush();
            $this->log->record(SecurityLog::EMAIL_VERIFIED, $user->getEmail());
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    // The same answer whether the login has an account or not, verified or not.
    #[Route('/resend', name: 'account_email_resend', methods: ['POST'])]
    public function resend(Request $request): JsonResponse
    {
        if (!$this->delivery->isOn()) {
            return new JsonResponse(['error' => 'mail_off'], Response::HTTP_SERVICE_UNAVAILABLE);
        }
        $body = $request->toArray();
        $login = mb_strtolower(trim(IdentityCheck::text($body, 'login')));
        foreach (['ip:'.ClientNetwork::of($request), 'login:'.$login] as $key) {
            if (!$this->verificationMailLimiter->create($key)->consume()->isAccepted()) {
                return IdentityCheck::tooMany();
            }
        }

        try {
            $user = $this->logins->loadUserByIdentifier($login);
            if (!$user->isEmailVerified() && !$user->isSuspended()) {
                $this->links->send($user, MailLanguage::of($body));
            }
        } catch (UserNotFoundException) {
        } catch (TransportExceptionInterface $exception) {
            // An error here would tell that the account exists: only the log says it.
            $this->logger->error('The verification mail did not leave.', ['exception' => $exception]);
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function accountOf(Request $request): ?User
    {
        $body = $request->toArray();
        $user = $this->users->findOneByEmail(IdentityCheck::text($body, 'email'));
        $expires = \is_int($body['expires'] ?? null) ? $body['expires'] : 0;

        return $user instanceof User && $this->links->isValid($user, $expires, IdentityCheck::text($body, 'hash')) ? $user : null;
    }

    private static function invalidLink(): JsonResponse
    {
        return new JsonResponse(['error' => 'invalid_link'], Response::HTTP_BAD_REQUEST);
    }
}
