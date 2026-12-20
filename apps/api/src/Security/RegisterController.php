<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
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
    private const string USERNAME = '/^[a-z0-9._-]{3,30}$/';

    public function __construct(
        private UserRepository $users,
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $hasher,
        private PasswordRules $rules,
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
        $username = mb_strtolower(trim(\is_string($body['username'] ?? null) ? $body['username'] : ''));
        $email = mb_strtolower(trim(\is_string($body['email'] ?? null) ? $body['email'] : ''));
        $password = \is_string($body['password'] ?? null) ? $body['password'] : '';

        $errors = array_filter([
            'username' => $this->usernameError($username),
            'email' => $this->emailError($email),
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

    private function usernameError(string $username): ?string
    {
        if (1 !== preg_match(self::USERNAME, $username)) {
            return 'invalid';
        }

        return $this->users->findOneByUsername($username) instanceof User ? 'taken' : null;
    }

    // Saying an email is taken tells who has an account: sign-up cannot work without it, and login does not.
    private function emailError(string $email): ?string
    {
        if (mb_strlen($email) > 180 || false === filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            return 'invalid';
        }

        return $this->users->findOneByEmail($email) instanceof User ? 'taken' : null;
    }
}
