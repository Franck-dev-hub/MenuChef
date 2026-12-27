<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\AccountDeletion;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// The danger zone: pause the account, or schedule its deletion. Both sign out everywhere, a login undoes both.
final readonly class AccountEndController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private IdentityCheck $identity,
        private Admins $admins,
        private Security $security,
        private SecurityLog $log,
        private SecurityMails $mails,
    ) {
    }

    #[Route('/api/auth/account/pause', name: 'account_pause', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function pause(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $refused = $this->identity->refusal($user, $request->toArray());
        if ($refused instanceof JsonResponse) {
            return $refused;
        }

        $this->log->record(SecurityLog::ACCOUNT_PAUSED, $user->getEmail());
        $user->pause();
        $this->entityManager->flush();
        $this->security->logout(false);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    // The username typed again too. The account waits 30 days, paused: a stolen session cannot erase it.
    #[Route('/api/auth/account/delete', name: 'account_delete', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function delete(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        $body = $request->toArray();
        if (IdentityCheck::text($body, 'confirmation') !== $user->getUsername()) {
            return new JsonResponse(['error' => 'confirmation'], Response::HTTP_BAD_REQUEST);
        }
        $refused = $this->identity->refusal($user, $body);
        if ($refused instanceof JsonResponse) {
            return $refused;
        }
        if ($this->admins->isLast($user)) {
            return new JsonResponse(['error' => 'last_admin'], Response::HTTP_CONFLICT);
        }

        $deletion = new AccountDeletion($user);
        $this->entityManager->persist($deletion);
        $user->pause();
        $this->entityManager->flush();
        $this->log->record(SecurityLog::DELETION_ASKED, $user->getEmail());
        $this->mails->deletionScheduled($user, $deletion->getDueAt());
        $this->security->logout(false);

        return new JsonResponse(['dueAt' => $deletion->getDueAt()->format(\DATE_ATOM)]);
    }
}
