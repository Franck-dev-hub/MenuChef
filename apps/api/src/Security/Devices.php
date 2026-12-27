<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\AccountDevice;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;

/**
 * The browsers and apps of each account: a browser is named by a long-lived cookie, an app by its token.
 */
final readonly class Devices
{
    public const string COOKIE = 'device';
    // A new cookie for a browser that has none: the response sets it, see DeviceCookie.
    public const string NEW_COOKIE = '_device_cookie';
    private const int LIFETIME = 31_536_000;
    private const string TOUCH_AFTER = '-1 hour';
    // Enough to recognise a device, too little to track it.
    private const array BROWSERS = ['Edg/' => 'Edge', 'OPR/' => 'Opera', 'Firefox/' => 'Firefox', 'Chrome/' => 'Chrome', 'Safari/' => 'Safari'];
    private const array SYSTEMS = ['Android' => 'Android', 'iPhone' => 'iOS', 'iPad' => 'iOS', 'Windows' => 'Windows', 'Mac OS' => 'macOS', 'CrOS' => 'ChromeOS', 'Linux' => 'Linux'];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private NativeTokens $tokens,
    ) {
    }

    // The key of the browser or app behind a request, null for a browser seen for the first time.
    public static function keyOf(Request $request): ?string
    {
        $token = BearerRequest::token($request);
        if (null !== $token) {
            return hash('sha256', $token);
        }
        $cookie = $request->attributes->get(self::NEW_COOKIE) ?? $request->cookies->get(self::COOKIE);

        return \is_string($cookie) && 1 === preg_match('/^[0-9a-f]{64}$/', $cookie) ? hash('sha256', $cookie) : null;
    }

    // Gives a browser its cookie when it has none, for the response to set.
    public static function nameBrowser(Request $request): void
    {
        if (null === self::keyOf($request)) {
            $request->attributes->set(self::NEW_COOKIE, bin2hex(random_bytes(32)));
        }
    }

    public static function cookie(string $value, bool $secure): Cookie
    {
        return Cookie::create(self::COOKIE, $value, time() + self::LIFETIME, '/', null, $secure, true, false, Cookie::SAMESITE_LAX);
    }

    /**
     * Records a sign-in. Returns the device when it is new to an account that had others: worth a mail.
     */
    public function signedIn(User $user, string $key, string $kind, string $userAgent): ?AccountDevice
    {
        $device = $this->find($user, $key);
        if ($device instanceof AccountDevice) {
            $device->see();
            $this->entityManager->flush();

            return null;
        }
        $known = [] !== $this->of($user);
        $device = new AccountDevice($user, $key, $kind, AccountDevice::APP === $kind ? null : self::pick($userAgent, self::BROWSERS), self::pick($userAgent, self::SYSTEMS));
        $this->entityManager->persist($device);
        $this->entityManager->flush();
        $this->entityManager->createQuery('DELETE FROM '.AccountDevice::class.' d WHERE d.lastSeenAt < :limit')
            ->setParameter('limit', new \DateTimeImmutable(AccountDevice::RETENTION))
            ->execute();

        return $known ? $device : null;
    }

    // At most once an hour per device: the app asks /api/auth/me on every load.
    public function seen(User $user, string $key): void
    {
        $device = $this->find($user, $key);
        if ($device instanceof AccountDevice && $device->getLastSeenAt() < new \DateTimeImmutable(self::TOUCH_AFTER)) {
            $device->see();
            $this->entityManager->flush();
        }
    }

    /**
     * @return list<AccountDevice> the most recent first
     */
    public function of(User $user): array
    {
        return $this->entityManager->getRepository(AccountDevice::class)->findBy(['user' => $user], ['lastSeenAt' => 'DESC', 'id' => 'DESC']);
    }

    public function knows(User $user, string $key): bool
    {
        return $this->find($user, $key) instanceof AccountDevice;
    }

    // An app loses its token, a browser is stopped by SignedOutDevices. False for a device of another account.
    public function signOut(User $user, int $id): bool
    {
        $device = $this->entityManager->getRepository(AccountDevice::class)->findOneBy(['user' => $user, 'id' => $id]);
        if (!$device instanceof AccountDevice) {
            return false;
        }
        if (AccountDevice::APP === $device->getKind()) {
            $this->tokens->revokeHash($device->getKey());
        }
        $this->entityManager->remove($device);
        $this->entityManager->flush();

        return true;
    }

    // The app's new token after a password change: the same device, under its new key.
    public function rekey(User $user, string $from, string $to): void
    {
        $this->entityManager->createQuery('UPDATE '.AccountDevice::class.' d SET d.key = :to WHERE d.user = :user AND d.key = :from')
            ->setParameter('to', $to)->setParameter('user', $user)->setParameter('from', $from)
            ->execute();
    }

    private function find(User $user, string $key): ?AccountDevice
    {
        return $this->entityManager->getRepository(AccountDevice::class)->findOneBy(['user' => $user, 'key' => $key]);
    }

    /**
     * @param array<string, string> $names the first needle found names it: Chrome's agent also says Safari
     */
    private static function pick(string $userAgent, array $names): ?string
    {
        foreach ($names as $needle => $name) {
            if (str_contains($userAgent, $needle)) {
                return $name;
            }
        }

        return null;
    }
}
