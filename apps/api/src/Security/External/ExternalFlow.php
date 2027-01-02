<?php

declare(strict_types=1);

namespace App\Security\External;

use App\Entity\User;
use App\Security\IdentityCheck;
use App\Security\MailLanguage;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

// The trip to the provider and back, for the site and the apps alike.
final readonly class ExternalFlow
{
    private const string PATH = '/api/auth/external/';

    /**
     * @param list<string> $appSchemes
     */
    public function __construct(
        private ExternalProviders $providers,
        private ExternalStore $store,
        private LoggerInterface $logger,
        #[Autowire(env: 'DEFAULT_URI')] private string $site,
        #[Autowire(param: 'app.default_language')] private string $defaultLanguage,
        #[Autowire(param: 'app.app_schemes')] private array $appSchemes,
    ) {
    }

    /**
     * Answers the address to open. $user links a login to their account, null logs in.
     *
     * @param array<mixed> $body
     */
    public function start(Request $request, string $name, array $body, ?User $user = null): JsonResponse
    {
        $provider = $this->providers->get($name);
        if (!$provider instanceof ExternalProvider) {
            return new JsonResponse(['error' => 'unknown_provider'], Response::HTTP_NOT_FOUND);
        }
        $challenge = IdentityCheck::text($body, 'challenge');
        $returnUri = IdentityCheck::text($body, 'returnUri');
        $app = '' !== $challenge || '' !== $returnUri;
        if ($app && (1 !== preg_match('/^[\w-]{43}$/', $challenge) || !$this->returnsToApp($returnUri))) {
            return new JsonResponse(['error' => 'invalid_return'], Response::HTTP_BAD_REQUEST);
        }

        $state = ExternalStore::secret();
        // Google takes plain HTTP on localhost only: a dev stack is tried there.
        $site = 'localhost' === $request->getHost() ? $request->getSchemeAndHttpHost() : rtrim($this->site, '/');
        $browser = $request->cookies->get(ExternalStore::COOKIE);
        $browser = \is_string($browser) && 1 === preg_match('/^[0-9a-f]{64}$/', $browser) ? $browser : ExternalStore::secret();
        $attempt = new ExternalAttempt(
            provider: $name,
            redirectUri: $site.self::PATH.$name.'/callback',
            nonce: ExternalStore::secret(),
            verifier: ExternalStore::secret(),
            language: MailLanguage::of($body),
            remember: true === ($body['remember'] ?? null),
            userId: $user?->getId(),
            browser: $app ? null : hash('sha256', $browser),
            challenge: $app ? $challenge : null,
            returnUri: $app ? $returnUri : null,
        );
        $this->store->saveAttempt($state, $attempt);
        if ($app) {
            // The app's own window is not the browser: it gets its cookie by opening this address.
            return new JsonResponse(['url' => $site.self::PATH.$name.'/open?state='.$state]);
        }

        $response = new JsonResponse(['url' => $this->authorization($provider, $attempt, $state)]);
        $response->headers->setCookie(self::cookie($browser, $request));

        return $response;
    }

    // The first step of an app's login, in the system browser.
    public function open(Request $request, string $name): Response
    {
        $state = $request->query->getString('state');
        $attempt = $this->store->attempt($state);
        $provider = $this->providers->get($name);
        // Opened once: a second browser would take the login of the first.
        if (!$attempt instanceof ExternalAttempt || !$provider instanceof ExternalProvider || $attempt->provider !== $name || null !== $attempt->browser) {
            return $this->back(null, ['error' => 'expired']);
        }
        $browser = ExternalStore::secret();
        $this->store->saveAttempt($state, $attempt->in(hash('sha256', $browser)));

        $response = new RedirectResponse($this->authorization($provider, $attempt, $state));
        $response->headers->setCookie(self::cookie($browser, $request));

        return $response;
    }

    public function finish(Request $request, string $name): Response
    {
        $state = $request->query->getString('state');
        $attempt = $this->store->attempt($state);
        // Another browser than the one that left was sent here by someone else.
        if (!$attempt instanceof ExternalAttempt || $attempt->provider !== $name || null === $attempt->browser
            || !hash_equals($attempt->browser, ExternalStore::browser($request))) {
            return $this->back(null, ['error' => 'expired']);
        }
        $this->store->forgetAttempt($state);
        if ($request->query->has('error')) {
            return $this->back($attempt, ['error' => 'access_denied' === $request->query->getString('error') ? 'cancelled' : 'provider']);
        }
        try {
            $provider = $this->providers->get($name) ?? throw new ExternalProviderFailed('The provider was turned off meanwhile.');
            $identity = $provider->identify($request->query->getString('code'), $attempt->redirectUri, $attempt->nonce, $attempt->verifier);
        } catch (ExternalProviderFailed $exception) {
            $this->logger->error('The external login failed.', ['provider' => $name, 'exception' => $exception]);

            return $this->back($attempt, ['error' => 'provider']);
        }

        return $this->back($attempt, ['code' => $this->store->saveTicket(new ExternalTicket(
            $identity,
            $attempt->remember,
            $attempt->userId,
            null === $attempt->challenge ? $attempt->browser : null,
            $attempt->challenge,
        ))]);
    }

    private function authorization(ExternalProvider $provider, ExternalAttempt $attempt, string $state): string
    {
        return $provider->authorizationUrl($attempt->redirectUri, $state, $attempt->nonce, ExternalStore::challenge($attempt->verifier));
    }

    /**
     * @param array<string, string> $answer
     */
    private function back(?ExternalAttempt $attempt, array $answer): RedirectResponse
    {
        return new RedirectResponse(($attempt->returnUri ?? '/'.($attempt->language ?? $this->defaultLanguage).'/external-login').'?'.http_build_query($answer));
    }

    // Any port of the loopback, as RFC 8252 asks: the desktop app listens on a free one.
    private function returnsToApp(string $uri): bool
    {
        return 1 === preg_match('#^http://127\.0\.0\.1:\d{1,5}/external-login$#D', $uri)
            || \in_array($uri, array_map(static fn (string $scheme): string => $scheme.'://external-login', $this->appSchemes), true);
    }

    private static function cookie(string $value, Request $request): Cookie
    {
        // Lax, not Strict: the provider sends the browser back from its own site.
        return Cookie::create(ExternalStore::COOKIE, $value, time() + 2 * ExternalStore::LIFETIME, self::PATH, null, $request->isSecure(), true, false, Cookie::SAMESITE_LAX);
    }
}
