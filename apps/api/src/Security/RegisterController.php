<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Http\ClientNetwork;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

final readonly class RegisterController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $hasher,
        private PasswordRules $rules,
        private EmailRules $emails,
        private UsernameRules $usernames,
        private EmailVerificationLinks $links,
        private AccountLanguage $languages,
        private MailDelivery $delivery,
        private LoggerInterface $logger,
        private RateLimiterFactoryInterface $registrationLimiter,
    ) {
    }

    #[Route('/api/auth/register', name: 'auth_register', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        // Without its mail, the account could never log in.
        if (!$this->delivery->isOn()) {
            $this->logger->critical('Sign-up refused: MAILER_DSN sends no mail.');

            return new JsonResponse(['error' => 'mail_off'], Response::HTTP_SERVICE_UNAVAILABLE);
        }
        if (!$this->registrationLimiter->create(ClientNetwork::of($request))->consume()->isAccepted()) {
            return new JsonResponse(['error' => 'too_many_attempts'], Response::HTTP_TOO_MANY_REQUESTS);
        }
        $body = $request->toArray();
        $username = UsernameRules::normalise($body['username'] ?? null);
        $email = mb_strtolower(trim(\is_string($body['email'] ?? null) ? $body['email'] : ''));
        $password = \is_string($body['password'] ?? null) ? $body['password'] : '';

        $errors = array_filter([
            'username' => $this->usernames->check($username),
            'email' => $this->emails->check($email),
            'password' => $this->rules->check($password, $email, $username),
        ]);
        if ([] !== $errors || '' === $username || '' === $email) {
            return new JsonResponse(['errors' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user = new User($email, $username);
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $user->setLanguage($this->languages->known($body['language'] ?? null));
        try {
            // One transaction: a mail that fails leaves no account to block the next try.
            $this->entityManager->wrapInTransaction(function () use ($user, $body): void {
                $this->entityManager->persist($user);
                $this->entityManager->flush();
                $this->links->send($user, MailLanguage::of($body));
            });
        } catch (UniqueConstraintViolationException) {
            // Two sign-ups raced for the same name or email: the second learns it is taken.
            return new JsonResponse(['errors' => ['email' => 'taken']], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (TransportExceptionInterface $exception) {
            $this->logger->error('The verification mail did not leave.', ['exception' => $exception]);

            return new JsonResponse(['error' => 'mail_failed'], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        // No body: an app installed before this check would take it for a signed-in account.
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
