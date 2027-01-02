<?php

declare(strict_types=1);

namespace App\Security\External;

use App\Entity\User;
use App\Http\ClientNetwork;
use App\Security\AuthController;
use App\Security\IdentityCheck;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

// Signing in with an outside account.
#[Route('/api/auth/external')]
final readonly class ExternalLoginController
{
    public function __construct(
        private ExternalProviders $providers,
        private ExternalFlow $flow,
        private RateLimiterFactoryInterface $externalLoginLimiter,
    ) {
    }

    #[Route('', name: 'auth_external', methods: ['GET'])]
    public function providers(): JsonResponse
    {
        return new JsonResponse(array_keys($this->providers->on()));
    }

    #[Route('/{provider}/start', name: 'auth_external_start', requirements: ['provider' => '[a-z]{1,20}'], methods: ['POST'])]
    public function start(string $provider, Request $request): JsonResponse
    {
        if (!$this->externalLoginLimiter->create(ClientNetwork::of($request))->consume()->isAccepted()) {
            return IdentityCheck::tooMany();
        }

        return $this->flow->start($request, $provider, $request->toArray());
    }

    #[Route('/{provider}/open', name: 'auth_external_open', requirements: ['provider' => '[a-z]{1,20}'], methods: ['GET'])]
    public function open(string $provider, Request $request): Response
    {
        return $this->flow->open($request, $provider);
    }

    #[Route('/{provider}/callback', name: 'auth_external_callback', requirements: ['provider' => '[a-z]{1,20}'], methods: ['GET'])]
    public function callback(string $provider, Request $request): Response
    {
        return $this->flow->finish($request, $provider);
    }

    // ExternalLoginAuthenticator runs first: this answers only once the user is logged in.
    #[Route('/login', name: ExternalLoginAuthenticator::SITE, methods: ['POST'])]
    public function login(#[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(AuthController::describe($user));
    }

    // The same for the apps, which get their token from the authenticator.
    #[Route('/token', name: ExternalLoginAuthenticator::APP, methods: ['POST'])]
    public function token(): JsonResponse
    {
        return new JsonResponse(['error' => 'missing_credentials'], Response::HTTP_UNAUTHORIZED);
    }
}
