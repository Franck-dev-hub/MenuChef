<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/auth')]
final class AuthController
{
    // The json_login authenticator runs first: this answers only once the user is logged in.
    #[Route('/login', name: 'auth_login', methods: ['POST'])]
    public function login(#[CurrentUser] ?User $user): JsonResponse
    {
        return $user instanceof User
            ? new JsonResponse(self::describe($user))
            : new JsonResponse(['error' => 'missing_credentials'], Response::HTTP_UNAUTHORIZED);
    }

    // The same, for a native build: the native_login firewall answers once the user is logged in.
    #[Route('/token', name: 'auth_token', methods: ['POST'])]
    public function token(): JsonResponse
    {
        return new JsonResponse(['error' => 'missing_credentials'], Response::HTTP_UNAUTHORIZED);
    }

    #[Route('/me', name: 'auth_me', methods: ['GET'])]
    public function me(#[CurrentUser] ?User $user): JsonResponse
    {
        return $user instanceof User
            ? new JsonResponse(self::describe($user))
            : new JsonResponse(['error' => 'not_logged_in'], Response::HTTP_UNAUTHORIZED);
    }

    // The firewall handles the request: the logout listener answers before this runs.
    #[Route('/logout', name: 'auth_logout', methods: ['POST'])]
    public function logout(): never
    {
        throw new \LogicException('The firewall handles the logout.');
    }

    /**
     * @return array{email: string, username: string, hue: ?string, language: ?string, roles: list<string>, hasPassword: bool}
     */
    public static function describe(User $user): array
    {
        return [
            'email' => $user->getUserIdentifier(),
            'username' => $user->getUsername(),
            'hue' => $user->getAvatarHue(),
            'language' => $user->getLanguage(),
            'roles' => $user->getRoles(),
            'hasPassword' => IdentityCheck::hasPassword($user),
        ];
    }
}
