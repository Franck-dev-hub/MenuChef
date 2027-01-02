<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final readonly class MailCodeController
{
    public function __construct(
        private MailCodes $codes,
        private MailDelivery $delivery,
        private LoggerInterface $logger,
        private RateLimiterFactoryInterface $verificationMailLimiter,
    ) {
    }

    #[Route('/api/auth/account/code', name: 'account_mail_code', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED')]
    public function __invoke(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        // The password is the stronger proof: a mailbox left open must not replace it.
        if (IdentityCheck::hasPassword($user)) {
            return new JsonResponse(['error' => 'has_password'], Response::HTTP_CONFLICT);
        }
        if (!$this->delivery->isOn()) {
            return new JsonResponse(['error' => 'mail_off'], Response::HTTP_SERVICE_UNAVAILABLE);
        }
        if (!$this->verificationMailLimiter->create('user:'.$user->getId())->consume()->isAccepted()) {
            return IdentityCheck::tooMany();
        }
        try {
            $this->codes->send($user, MailLanguage::of($request->toArray()));
        } catch (TransportExceptionInterface $exception) {
            $this->logger->error('The code did not leave.', ['exception' => $exception]);

            return new JsonResponse(['error' => 'mail_failed'], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
