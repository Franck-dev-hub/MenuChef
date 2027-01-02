<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;

/**
 * After every other session of an account ended: this one goes on, signed in again or with a new token.
 */
final readonly class SessionKeeper
{
    public function __construct(
        private Security $security,
        private NativeTokens $tokens,
        private Devices $devices,
    ) {
    }

    /**
     * @return string|null the app's new token, null for a browser: its cookies carry its session
     */
    public function keep(User $user, Request $request): ?string
    {
        $bearer = BearerRequest::token($request);
        if (null !== $bearer) {
            $token = $this->tokens->issue($user);
            $this->devices->rekey($user, hash('sha256', $bearer), hash('sha256', $token));

            return $token;
        }
        // The remember-me cookie was signed on the old stamp: a remembered browser stays remembered.
        $badges = $request->cookies->has('REMEMBERME') ? [(new RememberMeBadge())->enable()] : [];
        $this->security->login($user, 'json_login', 'main', $badges);

        return null;
    }
}
