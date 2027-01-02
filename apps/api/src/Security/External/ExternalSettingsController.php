<?php

declare(strict_types=1);

namespace App\Security\External;

use App\Entity\User;
use App\Security\IdentityCheck;
use App\Security\SessionKeeper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// The outside accounts of one's own account: the list, a new one, one less.
#[Route('/api/auth/external')]
#[IsGranted('IS_AUTHENTICATED')]
final readonly class ExternalSettingsController
{
    public function __construct(
        private ExternalProviders $providers,
        private ExternalLogins $logins,
        private ExternalFlow $flow,
        private ExternalStore $store,
        private IdentityCheck $identity,
        private SessionKeeper $keeper,
        private EntityManagerInterface $entityManager,
    ) {
    }

    // One turned off is still listed while it is linked, for its owner to remove it.
    #[Route('/accounts', name: 'account_external', methods: ['GET'])]
    public function accounts(#[CurrentUser] User $user): JsonResponse
    {
        $logins = $this->logins->of($user);
        $names = array_unique([...array_keys($this->providers->on()), ...array_keys($logins)]);

        return new JsonResponse(array_map(fn (string $name): array => [
            'provider' => $name,
            'label' => $this->providers->label($name),
            'account' => isset($logins[$name]) ? $logins[$name]->getName() : null,
        ], array_values($names)));
    }

    #[Route('/{provider}/link', name: 'account_external_start', requirements: ['provider' => '[a-z]{1,20}'], methods: ['POST'])]
    public function start(#[CurrentUser] User $user, string $provider, Request $request): JsonResponse
    {
        $body = $request->toArray();
        $refused = $this->identity->refusal($user, $body);
        if ($refused instanceof JsonResponse) {
            return $refused;
        }
        if (isset($this->logins->of($user)[$provider])) {
            return new JsonResponse(['error' => 'already_linked'], Response::HTTP_CONFLICT);
        }

        return $this->flow->start($request, $provider, $body, $user);
    }

    // Only for the account that asked: no one links theirs to another's.
    #[Route('/link', name: 'account_external_link', methods: ['POST'])]
    public function link(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $body = $request->toArray();
        $ticket = $this->store->ticket($request, $body);
        if (!$ticket instanceof ExternalTicket || null === $ticket->userId || $ticket->userId !== $user->getId()) {
            return new JsonResponse(['error' => 'expired'], Response::HTTP_CONFLICT);
        }
        $this->store->forgetTicket($body);
        $owner = $this->logins->ownerOf($ticket->identity);
        if ($owner instanceof User) {
            return new JsonResponse(['error' => $owner === $user ? 'already_linked' : 'taken'], Response::HTTP_CONFLICT);
        }
        if (isset($this->logins->of($user)[$ticket->identity->provider])) {
            return new JsonResponse(['error' => 'already_linked'], Response::HTTP_CONFLICT);
        }
        $this->logins->add($user, $ticket->identity);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    // Every other session ends: one of them may have come in through this login.
    #[Route('/{provider}/remove', name: 'account_external_remove', requirements: ['provider' => '[a-z]{1,20}'], methods: ['POST'])]
    public function remove(#[CurrentUser] User $user, string $provider, Request $request): JsonResponse
    {
        $refused = $this->identity->refusal($user, $request->toArray());
        if ($refused instanceof JsonResponse) {
            return $refused;
        }
        if (!$this->logins->remove($user, $provider)) {
            return new JsonResponse(['error' => 'last_login'], Response::HTTP_CONFLICT);
        }
        $user->endSessions();
        $this->entityManager->flush();
        $token = $this->keeper->keep($user, $request);

        return null === $token ? new JsonResponse(null, Response::HTTP_NO_CONTENT) : new JsonResponse(['token' => $token]);
    }
}
