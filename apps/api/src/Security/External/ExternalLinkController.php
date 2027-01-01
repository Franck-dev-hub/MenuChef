<?php

declare(strict_types=1);

namespace App\Security\External;

use App\Entity\User;
use App\Http\ClientNetwork;
use App\Mail\AccountMail;
use App\Repository\UserRepository;
use App\Security\AccountLanguage;
use App\Security\IdentityCheck;
use App\Security\MailDelivery;
use App\Security\MailLanguage;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

// The owner of an account with the same address proves it by mail instead of the password.
#[Route('/api/auth/external/mail')]
final readonly class ExternalLinkController
{
    public function __construct(
        private ExternalStore $store,
        private ExternalAccounts $accounts,
        private ExternalLogins $logins,
        private ExternalProviders $providers,
        private UserRepository $users,
        private EntityManagerInterface $entityManager,
        private IdentityCheck $identity,
        private AccountLanguage $languages,
        private MailDelivery $delivery,
        private AccountMail $mail,
        private LoggerInterface $logger,
        private RateLimiterFactoryInterface $verificationMailLimiter,
        #[Autowire(env: 'DEFAULT_URI')] private string $site,
    ) {
    }

    #[Route('', name: 'auth_external_mail', methods: ['POST'])]
    public function send(Request $request): JsonResponse
    {
        if (!$this->delivery->isOn()) {
            return new JsonResponse(['error' => 'mail_off'], Response::HTTP_SERVICE_UNAVAILABLE);
        }
        $body = $request->toArray();
        $ticket = $this->store->ticket($request, $body);
        if (!$ticket instanceof ExternalTicket || null !== $ticket->userId) {
            return self::error('expired');
        }
        try {
            $user = $this->accounts->sameEmail($ticket->identity);
        } catch (ExternalLoginRefused $refused) {
            return self::error($refused->getMessageKey());
        }
        if (!$user instanceof User) {
            return self::error('expired');
        }
        foreach (['ip:'.ClientNetwork::of($request), 'user:'.$user->getId()] as $key) {
            if (!$this->verificationMailLimiter->create($key)->consume()->isAccepted()) {
                return IdentityCheck::tooMany();
            }
        }

        $language = $this->languages->of($user, MailLanguage::of($body));
        $link = rtrim($this->site, '/').'/'.$language.'/link-login?'.http_build_query(['token' => $this->store->saveLink(ExternalLink::to($user, $ticket->identity))]);
        try {
            $this->mail->send(AccountMail::EXTERNAL_LINK, $language, $user->getEmail(), ['{provider}' => $this->providers->label($ticket->identity->provider)], $link);
        } catch (TransportExceptionInterface $exception) {
            $this->logger->error('The mail to link a login did not leave.', ['exception' => $exception]);

            return new JsonResponse(['error' => 'mail_failed'], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    // Changes nothing: a mail scanner opens links, only the button of the page may confirm.
    #[Route('/check', name: 'auth_external_mail_check', methods: ['POST'])]
    public function check(Request $request): JsonResponse
    {
        [$user, $link] = $this->opened($request->toArray()) ?? [null, null];

        return null === $user
            ? self::error('invalid_link')
            : new JsonResponse(['username' => $user->getUsername(), 'provider' => $this->providers->label($link->identity->provider)]);
    }

    #[Route('/confirm', name: 'auth_external_mail_confirm', methods: ['POST'])]
    public function confirm(Request $request): JsonResponse
    {
        $body = $request->toArray();
        [$user, $link] = $this->opened($body) ?? [null, null];
        if (null === $user) {
            return self::error('invalid_link');
        }
        $refused = $this->identity->codeRefusal($user, $body);
        if ($refused instanceof JsonResponse) {
            return $refused;
        }
        if ($this->logins->ownerOf($link->identity) instanceof User || isset($this->logins->of($user)[$link->identity->provider])) {
            return self::error('already_linked');
        }

        $this->store->forgetLink(IdentityCheck::text($body, 'token'));
        if (!$user->isEmailVerified()) {
            // Someone else may have opened it: neither their password nor their outside accounts may stay a way in.
            $user->setPassword('');
            $user->endSessions();
            $user->verifyEmail();
            $removed = $this->logins->clear($user);
            $this->entityManager->flush();
            $this->logins->announceRemoved($user, ...$removed);
        }
        $this->logins->add($user, $link->identity);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @param array<mixed> $body
     *
     * @return array{User, ExternalLink}|null
     */
    private function opened(array $body): ?array
    {
        $link = $this->store->link(IdentityCheck::text($body, 'token'));
        $user = $link instanceof ExternalLink ? $this->users->find($link->userId) : null;

        return $link instanceof ExternalLink && $user instanceof User && $link->fits($user) && !$user->isSuspended() ? [$user, $link] : null;
    }

    private static function error(string $error): JsonResponse
    {
        return new JsonResponse(['error' => $error], 'invalid_link' === $error ? Response::HTTP_BAD_REQUEST : Response::HTTP_CONFLICT);
    }
}
