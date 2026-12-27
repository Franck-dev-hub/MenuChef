<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\AccountDevice;
use App\Entity\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

// The login of a native build answers with its bearer token instead of a session cookie.
final readonly class NativeLoginSuccess implements AuthenticationSuccessHandlerInterface
{
    public function __construct(
        private NativeTokens $tokens,
        private Devices $devices,
        private SecurityMails $mails,
    ) {
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): JsonResponse
    {
        $user = $token->getUser();
        \assert($user instanceof User);

        $bearer = $this->tokens->issue($user);
        $device = $this->devices->signedIn($user, hash('sha256', $bearer), AccountDevice::APP, (string) $request->headers->get('User-Agent'));
        if ($device instanceof AccountDevice) {
            $this->mails->newDevice($user, $device);
        }

        return new JsonResponse(['token' => $bearer, 'user' => AuthController::describe($user)]);
    }
}
