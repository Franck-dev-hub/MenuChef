<?php

declare(strict_types=1);

namespace App\Security\External;

use App\Security\IdentityCheck;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;

// The attempts, tickets and mailed links, each under the hash of its secret.
final readonly class ExternalStore
{
    public const string COOKIE = 'external_login';
    public const int LIFETIME = 600;
    private const int LINK_LIFETIME = 3600;

    public function __construct(
        #[Autowire(service: 'sign_in.cache')]
        private CacheItemPoolInterface $pool,
    ) {
    }

    public function saveAttempt(string $state, ExternalAttempt $attempt): void
    {
        $this->save('attempt', $state, $attempt, self::LIFETIME);
    }

    public function attempt(string $state): ?ExternalAttempt
    {
        $attempt = $this->read('attempt', $state);

        return $attempt instanceof ExternalAttempt ? $attempt : null;
    }

    public function forgetAttempt(string $state): void
    {
        $this->forget('attempt', $state);
    }

    public function saveTicket(ExternalTicket $ticket): string
    {
        $code = self::secret();
        $this->save('ticket', $code, $ticket, self::LIFETIME);

        return $code;
    }

    /**
     * Only for the browser or the app that asked: a code read in a log opens nothing.
     *
     * @param array<mixed> $body
     */
    public function ticket(Request $request, array $body): ?ExternalTicket
    {
        $ticket = $this->read('ticket', IdentityCheck::text($body, 'ticket'));
        if (!$ticket instanceof ExternalTicket) {
            return null;
        }
        $asked = null !== $ticket->challenge
            ? hash_equals($ticket->challenge, self::challenge(IdentityCheck::text($body, 'verifier')))
            : null !== $ticket->browser && hash_equals($ticket->browser, self::browser($request));

        return $asked ? $ticket : null;
    }

    /**
     * @param array<mixed> $body
     */
    public function forgetTicket(array $body): void
    {
        $this->forget('ticket', IdentityCheck::text($body, 'ticket'));
    }

    public function saveLink(ExternalLink $link): string
    {
        $token = self::secret();
        $this->save('link', $token, $link, self::LINK_LIFETIME);

        return $token;
    }

    public function link(string $token): ?ExternalLink
    {
        $link = $this->read('link', $token);

        return $link instanceof ExternalLink ? $link : null;
    }

    public function forgetLink(string $token): void
    {
        $this->forget('link', $token);
    }

    // base64url without padding, as PKCE wants it (RFC 7636).
    public static function challenge(string $verifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }

    public static function secret(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function browser(Request $request): string
    {
        return hash('sha256', (string) $request->cookies->get(self::COOKIE));
    }

    private function save(string $kind, string $secret, object $value, int $lifetime): void
    {
        $this->pool->save($this->pool->getItem(self::key($kind, $secret))->set($value)->expiresAfter($lifetime));
    }

    private function read(string $kind, string $secret): mixed
    {
        return $this->pool->getItem(self::key($kind, $secret))->get();
    }

    private function forget(string $kind, string $secret): void
    {
        $this->pool->deleteItem(self::key($kind, $secret));
    }

    private static function key(string $kind, string $secret): string
    {
        return $kind.'.'.hash('sha256', $secret);
    }
}
