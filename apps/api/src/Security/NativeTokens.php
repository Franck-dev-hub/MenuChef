<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Bearer tokens of the desktop and Android builds, which cannot carry the session cookie.
 * Only a hash is stored, and deleting it logs the app out at once, as with a session.
 */
final readonly class NativeTokens
{
    // 30 days from the last use, as the remember-me cookie.
    public const int LIFETIME = 2_592_000;
    private const int REFRESH_AFTER = 86_400;

    public function __construct(
        #[Autowire(service: 'native_tokens.cache')]
        private CacheItemPoolInterface $pool,
        private UserRepository $users,
    ) {
    }

    public function issue(User $user): string
    {
        $token = bin2hex(random_bytes(32));
        $this->save($token, $user);

        return $token;
    }

    // A new password or session stamp changes the fingerprint: every token issued before stops.
    public function resolve(string $token): ?User
    {
        $item = $this->pool->getItem(self::key($token));
        if (!$item->isHit()) {
            return null;
        }
        /** @var array{email: string, password: string, seen: int} $entry */
        $entry = $item->get();
        $user = $this->users->findOneByEmail($entry['email']);
        if (!$user instanceof User || $user->isSuspended() || $user->isPaused() || !hash_equals($entry['password'], self::fingerprint($user))) {
            $this->revoke($token);

            return null;
        }
        if ($entry['seen'] < time() - self::REFRESH_AFTER) {
            $this->save($token, $user);
        }

        return $user;
    }

    public function revoke(string $token): void
    {
        $this->pool->deleteItem(self::key($token));
    }

    // The device list only knows the hash of a token, which is also its key here.
    public function revokeHash(string $hash): void
    {
        $this->pool->deleteItem($hash);
    }

    private function save(string $token, User $user): void
    {
        $item = $this->pool->getItem(self::key($token));
        $item->set(['email' => $user->getEmail(), 'password' => self::fingerprint($user), 'seen' => time()]);
        $item->expiresAfter(self::LIFETIME);
        $this->pool->save($item);
    }

    private static function key(string $token): string
    {
        return hash('sha256', $token);
    }

    private static function fingerprint(User $user): string
    {
        return hash('sha256', $user->getPassword().$user->getSessionStamp());
    }
}
