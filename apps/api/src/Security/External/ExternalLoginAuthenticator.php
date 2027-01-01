<?php

declare(strict_types=1);

namespace App\Security\External;

use App\Entity\User;
use App\Security\IdentityCheck;
use App\Security\JsonAuthenticationFailure;
use App\Security\NativeLoginSuccess;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;

// The code outlives a refusal: the password, the 2FA code or the wake-up come with a second try.
final class ExternalLoginAuthenticator extends AbstractAuthenticator
{
    public const string SITE = 'auth_external_login';
    public const string APP = 'auth_external_token';
    private const string IDENTITY = '_external_identity';

    public function __construct(
        private readonly ExternalStore $store,
        private readonly ExternalAccounts $accounts,
        private readonly ExternalLogins $logins,
        private readonly NativeLoginSuccess $native,
        private readonly JsonAuthenticationFailure $failure,
    ) {
    }

    public function supports(Request $request): bool
    {
        return \in_array($request->attributes->get('_route'), [self::SITE, self::APP], true);
    }

    public function authenticate(Request $request): Passport
    {
        $body = self::body($request);
        $ticket = $this->store->ticket($request, $body);
        if (!$ticket instanceof ExternalTicket || null !== $ticket->userId) {
            throw new ExternalLoginRefused('expired');
        }
        $request->attributes->set(self::IDENTITY, $ticket->identity);

        $credentials = new ExternalCredentials();
        $user = $this->logins->ownerOf($ticket->identity);
        if (!$user instanceof User) {
            $user = $this->accounts->sameEmail($ticket->identity);
            if ($user instanceof User) {
                // Never linked on the address alone: its owner proves it, here by the password.
                $password = IdentityCheck::text($body, 'password');
                if ('' === $password) {
                    throw new ExternalLoginRefused(ExternalLoginRefused::LINK_NEEDED, details: ['email' => $user->getEmail()]);
                }
                $credentials = new PasswordCredentials($password);
            } else {
                $user = $this->accounts->create($ticket->identity, $request, $body['language'] ?? null);
            }
        }

        return new Passport(
            new UserBadge($user->getUserIdentifier(), static fn (): User => $user),
            $credentials,
            [new RememberMeBadge(['_remember_me' => $ticket->remember])],
        );
    }

    // Runs once the password and the 2FA code passed, before the check of the account's state.
    public function createToken(Passport $passport, string $firewallName): TokenInterface
    {
        $user = $passport->getUser();
        if ($user instanceof User && $passport->hasBadge(PasswordCredentials::class)) {
            // The provider verified this very address.
            $user->verifyEmail();
        }

        return parent::createToken($passport, $firewallName);
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        $this->store->forgetTicket(self::body($request));
        $user = $token->getUser();
        $identity = $request->attributes->get(self::IDENTITY);
        \assert($user instanceof User && $identity instanceof ExternalIdentity);
        if (!$this->logins->ownerOf($identity) instanceof User) {
            $this->logins->add($user, $identity);
        }

        return self::APP === $request->attributes->get('_route') ? $this->native->onAuthenticationSuccess($request, $token) : null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return $this->failure->onAuthenticationFailure($request, $exception);
    }

    /**
     * @return array<mixed>
     */
    private static function body(Request $request): array
    {
        $body = json_decode($request->getContent(), true);

        return \is_array($body) ? $body : [];
    }
}
