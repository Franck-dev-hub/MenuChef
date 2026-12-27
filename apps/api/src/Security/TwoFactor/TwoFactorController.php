<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use App\Entity\TwoFactor;
use App\Entity\User;
use App\Security\SecurityLog;
use App\Security\SecurityMails;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// The settings of one's own 2FA. Every code or password check counts against the same limit.
#[Route('/api/auth/two-factor')]
#[IsGranted('IS_AUTHENTICATED')]
final readonly class TwoFactorController
{
    public function __construct(
        private TwoFactorCodes $codes,
        private SecurityLog $log,
        private UserPasswordHasherInterface $hasher,
        private RateLimiterFactoryInterface $twoFactorLimiter,
        private SecurityMails $mails,
    ) {
    }

    #[Route('', name: 'two_factor_state', methods: ['GET'])]
    public function state(#[CurrentUser] User $user): JsonResponse
    {
        $twoFactor = $this->codes->of($user);
        $on = true === $twoFactor?->isConfirmed();

        return new JsonResponse(['on' => $on, 'backupCodes' => $on ? \count($twoFactor->getBackupCodes()) : 0]);
    }

    #[Route('/start', name: 'two_factor_start', methods: ['POST'])]
    public function start(#[CurrentUser] User $user): JsonResponse
    {
        return $this->codes->isOn($user)
            ? new JsonResponse(['error' => 'already_on'], Response::HTTP_CONFLICT)
            : new JsonResponse($this->codes->start($user));
    }

    #[Route('/confirm', name: 'two_factor_confirm', methods: ['POST'])]
    public function confirm(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        if (!$this->allowed($user)) {
            return self::tooMany();
        }
        $codes = $this->codes->confirm($user, self::field($request, 'code'));
        if (null === $codes) {
            return new JsonResponse(['error' => CodeRefused::INVALID], Response::HTTP_BAD_REQUEST);
        }
        $this->log->record(SecurityLog::TWO_FACTOR_ON, $user->getEmail());

        return new JsonResponse(['backupCodes' => $codes]);
    }

    #[Route('/backup-codes', name: 'two_factor_backup_codes', methods: ['POST'])]
    public function backupCodes(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        if (!$this->allowed($user)) {
            return self::tooMany();
        }
        $twoFactor = $this->codes->of($user);
        if (!$twoFactor instanceof TwoFactor || !$twoFactor->isConfirmed() || !$this->codes->check($twoFactor, self::field($request, 'code'))) {
            return new JsonResponse(['error' => CodeRefused::INVALID], Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse(['backupCodes' => $this->codes->renewBackupCodes($twoFactor)]);
    }

    // The password and a code: a session left open on a shared computer cannot turn it off.
    #[Route('/disable', name: 'two_factor_disable', methods: ['POST'])]
    public function disable(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        if (!$this->allowed($user)) {
            return self::tooMany();
        }
        $twoFactor = $this->codes->of($user);
        if (!$this->hasher->isPasswordValid($user, self::field($request, 'password'))) {
            return new JsonResponse(['error' => 'invalid_password'], Response::HTTP_BAD_REQUEST);
        }
        if (!$twoFactor instanceof TwoFactor || !$twoFactor->isConfirmed() || !$this->codes->check($twoFactor, self::field($request, 'code'))) {
            return new JsonResponse(['error' => CodeRefused::INVALID], Response::HTTP_BAD_REQUEST);
        }
        $this->codes->remove($user);
        $this->log->record(SecurityLog::TWO_FACTOR_OFF, $user->getEmail());
        $this->mails->twoFactorOff($user);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function allowed(User $user): bool
    {
        return $this->twoFactorLimiter->create('user:'.$user->getId())->consume()->isAccepted();
    }

    private static function tooMany(): JsonResponse
    {
        return new JsonResponse(['error' => 'too_many_attempts'], Response::HTTP_TOO_MANY_REQUESTS);
    }

    private static function field(Request $request, string $name): string
    {
        $body = json_decode($request->getContent(), true);

        return \is_array($body) && \is_string($body[$name] ?? null) ? $body[$name] : '';
    }
}
