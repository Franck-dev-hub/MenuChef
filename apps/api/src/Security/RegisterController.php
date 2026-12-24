<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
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
        private Security $security,
        private RateLimiterFactoryInterface $registrationLimiter,
    ) {
    }

    #[Route('/api/auth/register', name: 'auth_register', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        if (!$this->registrationLimiter->create((string) $request->getClientIp())->consume()->isAccepted()) {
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
        try {
            $this->entityManager->persist($user);
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            // Two sign-ups raced for the same name or email: the second learns it is taken.
            return new JsonResponse(['errors' => ['email' => 'taken']], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->security->login($user, 'json_login', 'main');

        return new JsonResponse(AuthController::describe($user), Response::HTTP_CREATED);
    }
}
