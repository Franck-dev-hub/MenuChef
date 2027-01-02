<?php

declare(strict_types=1);

namespace App\Security;

use App\Security\External\ExternalLoginRefused;
use App\Security\TwoFactor\CodeRefused;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccountStatusException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;

// One answer for a wrong email and a wrong password, so the API never tells which accounts exist.
final class JsonAuthenticationFailure implements AuthenticationFailureHandlerInterface
{
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): JsonResponse
    {
        if ($exception instanceof TooManyLoginAttemptsAuthenticationException) {
            $minutes = $exception->getMessageData()['%count%'] ?? null;

            return new JsonResponse(['error' => 'too_many_attempts'], Response::HTTP_TOO_MANY_REQUESTS, ['Retry-After' => (string) (60 * (\is_int($minutes) ? $minutes : 1))]);
        }

        // Only after the right password: UserChecker refuses the account then.
        if ($exception instanceof AccountStatusException) {
            $key = $exception->getMessageKey();
            $error = \in_array($key, [UserChecker::EMAIL_UNVERIFIED, 'account_paused', 'account_deleting'], true) ? $key : 'account_suspended';

            return new JsonResponse(['error' => $error], Response::HTTP_FORBIDDEN);
        }

        // Only after the right password too: the client asks for a code, then sends it with the rest.
        if ($exception instanceof CodeRefused) {
            return new JsonResponse(['error' => $exception->getMessageKey()], Response::HTTP_UNAUTHORIZED);
        }

        if ($exception instanceof ExternalLoginRefused) {
            return new JsonResponse(['error' => $exception->getMessageKey()] + $exception->getDetails(), $exception->getStatus());
        }

        return new JsonResponse(['error' => 'invalid_credentials'], Response::HTTP_UNAUTHORIZED);
    }
}
