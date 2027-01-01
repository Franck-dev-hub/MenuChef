<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use App\Entity\TwoFactor;
use App\Entity\User;
use App\Security\Admins;
use App\Security\IdentityCheck;
use App\Security\SecurityLog;
use App\Security\SecurityMails;
use App\Security\SessionKeeper;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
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
        private IdentityCheck $identity,
        private RateLimiterFactoryInterface $twoFactorLimiter,
        private SecurityMails $mails,
        private SessionKeeper $keeper,
    ) {
    }

    #[Route('', name: 'two_factor_state', methods: ['GET'])]
    public function state(#[CurrentUser] User $user): JsonResponse
    {
        $twoFactor = $this->codes->of($user);
        $on = true === $twoFactor?->isConfirmed();

        return new JsonResponse(['on' => $on, 'backupCodes' => $on ? \count($twoFactor->getBackupCodes()) : 0]);
    }

    // The password: a stolen session would otherwise lock the owner out behind its own 2FA.
    #[Route('/start', name: 'two_factor_start', methods: ['POST'])]
    public function start(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        if (!$this->allowed($user)) {
            return self::tooMany();
        }
        if ($this->codes->isOn($user)) {
            return new JsonResponse(['error' => 'already_on'], Response::HTTP_CONFLICT);
        }
        $refused = $this->identity->proofRefusal($user, $request->toArray());
        if ($refused instanceof JsonResponse) {
            return $refused;
        }
        $this->identity->forgetMailCode($user);

        return new JsonResponse($this->codes->start($user));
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
        // The other sessions gave no code: the back office must not open to them.
        $user->endSessions();
        $this->log->record(SecurityLog::TWO_FACTOR_ON, $user->getEmail());
        $this->mails->twoFactorOn($user);
        $token = $this->keeper->keep($user, $request);

        return new JsonResponse(['backupCodes' => $codes] + (null === $token ? [] : ['token' => $token]));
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
        $refused = $this->identity->proofRefusal($user, $request->toArray());
        if ($refused instanceof JsonResponse) {
            return $refused;
        }
        if (!$twoFactor instanceof TwoFactor || !$twoFactor->isConfirmed() || !$this->codes->check($twoFactor, self::field($request, 'code'))) {
            return new JsonResponse(['error' => CodeRefused::INVALID], Response::HTTP_BAD_REQUEST);
        }
        $this->identity->forgetMailCode($user);
        $wasAdmin = Admins::has($user);
        $this->codes->remove($user);
        if ($wasAdmin) {
            $user->endSessions();
        }
        $this->log->record(SecurityLog::TWO_FACTOR_OFF, $user->getEmail());
        $this->mails->twoFactorOff($user);
        // Losing the admin role signs the account out: this session goes on as an ordinary one.
        $token = $wasAdmin ? $this->keeper->keep($user, $request) : null;
        if (null !== $token) {
            return new JsonResponse(['token' => $token]);
        }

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
