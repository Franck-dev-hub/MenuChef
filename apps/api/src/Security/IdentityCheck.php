<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Security\TwoFactor\CodeRefused;
use App\Security\TwoFactor\TwoFactorCodes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * What a session left open cannot give: the password, and the code once 2FA is on.
 * Every change of an account counts against one limit.
 */
final readonly class IdentityCheck
{
    public function __construct(
        private UserPasswordHasherInterface $hasher,
        private TwoFactorCodes $twoFactor,
        private RateLimiterFactoryInterface $accountChangeLimiter,
    ) {
    }

    /**
     * The refusal to answer, or null when the limit, the password and the code all pass.
     *
     * @param array<mixed> $body
     */
    public function refusal(User $user, array $body): ?JsonResponse
    {
        if (!$this->allowed($user)) {
            return self::tooMany();
        }
        if (!$this->hasher->isPasswordValid($user, self::text($body, 'password'))) {
            return new JsonResponse(['error' => 'invalid_password'], Response::HTTP_BAD_REQUEST);
        }
        $twoFactor = $this->twoFactor->of($user);
        if (true === $twoFactor?->isConfirmed() && !$this->twoFactor->check($twoFactor, self::text($body, 'code'))) {
            return new JsonResponse(['error' => CodeRefused::INVALID], Response::HTTP_BAD_REQUEST);
        }

        return null;
    }

    public function allowed(User $user): bool
    {
        return $this->accountChangeLimiter->create('user:'.$user->getId())->consume()->isAccepted();
    }

    public static function tooMany(): JsonResponse
    {
        return new JsonResponse(['error' => 'too_many_attempts'], Response::HTTP_TOO_MANY_REQUESTS);
    }

    /**
     * @param array<mixed> $body
     */
    public static function text(array $body, string $name): string
    {
        return \is_string($body[$name] ?? null) ? $body[$name] : '';
    }
}
