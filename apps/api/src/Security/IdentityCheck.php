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
 * What a session left open cannot give: the password, or a mailed code without one, then the 2FA code.
 * Every change of an account counts against one limit.
 */
final readonly class IdentityCheck
{
    public function __construct(
        private UserPasswordHasherInterface $hasher,
        private TwoFactorCodes $twoFactor,
        private MailCodes $mailCodes,
        private RateLimiterFactoryInterface $accountChangeLimiter,
    ) {
    }

    /**
     * The refusal to answer, or null when the limit, the proof and the code all pass.
     *
     * @param array<mixed> $body
     */
    public function refusal(User $user, array $body): ?JsonResponse
    {
        if (!$this->allowed($user)) {
            return self::tooMany();
        }
        $refused = $this->proofRefusal($user, $body);
        if ($refused instanceof JsonResponse) {
            return $refused;
        }
        $twoFactor = $this->twoFactor->of($user);
        if (true === $twoFactor?->isConfirmed() && !$this->twoFactor->check($twoFactor, self::text($body, 'code'))) {
            return self::invalidCode();
        }
        $this->mailCodes->forget($user);

        return null;
    }

    /**
     * The password alone, or the mailed code: for a caller with a limit and a 2FA check of its own.
     *
     * @param array<mixed> $body
     */
    public function proofRefusal(User $user, array $body): ?JsonResponse
    {
        if (self::hasPassword($user)) {
            return $this->hasher->isPasswordValid($user, self::text($body, 'password'))
                ? null
                : new JsonResponse(['error' => 'invalid_password'], Response::HTTP_BAD_REQUEST);
        }

        return $this->mailCodes->matches($user, self::text($body, 'mailCode'))
            ? null
            : new JsonResponse(['error' => 'invalid_mail_code'], Response::HTTP_BAD_REQUEST);
    }

    /**
     * The 2FA code alone, for an owner already proven by a mailed link.
     *
     * @param array<mixed> $body
     */
    public function codeRefusal(User $user, array $body): ?JsonResponse
    {
        $twoFactor = $this->twoFactor->of($user);
        if (true !== $twoFactor?->isConfirmed()) {
            return null;
        }
        $code = self::text($body, 'code');
        if ('' === $code) {
            return new JsonResponse(['error' => CodeRefused::REQUIRED], Response::HTTP_UNAUTHORIZED);
        }
        if (!$this->allowed($user)) {
            return self::tooMany();
        }

        return $this->twoFactor->check($twoFactor, $code) ? null : self::invalidCode();
    }

    // An account opened with an external login has none until its owner creates one.
    public static function hasPassword(User $user): bool
    {
        return '' !== $user->getPassword();
    }

    public function forgetMailCode(User $user): void
    {
        $this->mailCodes->forget($user);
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

    private static function invalidCode(): JsonResponse
    {
        return new JsonResponse(['error' => CodeRefused::INVALID], Response::HTTP_BAD_REQUEST);
    }
}
