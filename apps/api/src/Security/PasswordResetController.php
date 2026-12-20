<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Signature\Exception\ExpiredSignatureException;
use Symfony\Component\Security\Core\Signature\Exception\InvalidSignatureException;
use Symfony\Component\Security\Core\Signature\SignatureHasher;

/**
 * A link signed on the password hash: it dies after an hour, or as soon as the password changes.
 */
#[Route('/api/auth/password')]
final readonly class PasswordResetController
{
    private const int LIFETIME = 3600;

    private SignatureHasher $signatures;

    public function __construct(
        private UserRepository $users,
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $hasher,
        private PasswordRules $rules,
        private MailerInterface $mailer,
        private RateLimiterFactoryInterface $passwordResetLimiter,
        PropertyAccessorInterface $propertyAccessor,
        #[Autowire(param: 'kernel.secret')] string $secret,
        #[Autowire(env: 'DEFAULT_URI')] private string $site,
        #[Autowire(env: 'MAILER_FROM')] private string $from,
    ) {
        $this->signatures = new SignatureHasher($propertyAccessor, ['password'], $secret, purpose: 'reset_password');
    }

    // The same answer whether the email has an account or not, so it tells no one who signed up.
    #[Route('/forgot', name: 'auth_password_forgot', methods: ['POST'])]
    public function forgot(Request $request): JsonResponse
    {
        $body = $request->toArray();
        $email = mb_strtolower(trim(\is_string($body['email'] ?? null) ? $body['email'] : ''));
        $language = \is_string($body['language'] ?? null) && 1 === preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $body['language']) ? $body['language'] : 'en-GB';
        foreach (['ip:'.$request->getClientIp(), 'email:'.$email] as $key) {
            if (!$this->passwordResetLimiter->create($key)->consume()->isAccepted()) {
                return new JsonResponse(['error' => 'too_many_attempts'], Response::HTTP_TOO_MANY_REQUESTS);
            }
        }

        $user = $this->users->findOneByEmail($email);
        if ($user instanceof User) {
            $expires = time() + self::LIFETIME;
            $link = rtrim($this->site, '/').'/'.$language.'/reset-password?'.http_build_query([
                'email' => $email,
                'expires' => $expires,
                'hash' => $this->signatures->computeSignatureHash($user, $expires),
            ]);
            $this->mailer->send(ResetMail::build($this->from, $email, $link, $language));
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/reset', name: 'auth_password_reset', methods: ['POST'])]
    public function reset(Request $request): JsonResponse
    {
        $body = $request->toArray();
        $user = $this->users->findOneByEmail(\is_string($body['email'] ?? null) ? $body['email'] : '');
        $expires = \is_int($body['expires'] ?? null) ? $body['expires'] : 0;
        $hash = \is_string($body['hash'] ?? null) ? $body['hash'] : '';
        $password = \is_string($body['password'] ?? null) ? $body['password'] : '';
        if (!$user instanceof User) {
            return new JsonResponse(['error' => 'invalid_link'], Response::HTTP_BAD_REQUEST);
        }
        try {
            $this->signatures->verifySignatureHash($user, $expires, $hash);
        } catch (ExpiredSignatureException|InvalidSignatureException) {
            return new JsonResponse(['error' => 'invalid_link'], Response::HTTP_BAD_REQUEST);
        }
        $error = $this->rules->check($password, $user->getUserIdentifier(), $user->getUsername());
        if (null !== $error) {
            return new JsonResponse(['errors' => ['password' => $error]], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // A new hash also ends the other sessions and remember-me cookies: both are tied to it.
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->entityManager->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
