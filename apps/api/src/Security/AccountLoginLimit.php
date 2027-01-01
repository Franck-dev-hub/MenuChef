<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\RateLimiter\LimiterInterface;
use Symfony\Component\RateLimiter\RateLimit;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * The tries of one account, whatever the IP: login_throttling only counts those of each IP.
 */
final readonly class AccountLoginLimit
{
    public function __construct(private RateLimiterFactoryInterface $loginAccountLimiter)
    {
    }

    // After login_throttling (2080), so a blocked IP stops using up the account's tries, and before the password check (0).
    #[AsEventListener(priority: 900)]
    public function onCheckPassport(CheckPassportEvent $event): void
    {
        $limit = $this->limiter($event->getPassport())?->consume();
        if (!$limit instanceof RateLimit || $limit->isAccepted()) {
            return;
        }

        throw new TooManyLoginAttemptsAuthenticationException(max(1, (int) ceil(($limit->getRetryAfter()->getTimestamp() - time()) / 60)));
    }

    #[AsEventListener]
    public function onLogin(LoginSuccessEvent $event): void
    {
        $this->limiter($event->getPassport())?->reset();
    }

    // A remembered browser must still open while a stranger uses up the tries.
    private function limiter(Passport $passport): ?LimiterInterface
    {
        $badge = $passport->getBadge(UserBadge::class);
        if (!$badge instanceof UserBadge || !OwnerLogin::is($passport)) {
            return null;
        }
        try {
            $user = $badge->getUser();
            $key = $user instanceof User ? 'user:'.$user->getId() : $user->getUserIdentifier();
        } catch (UserNotFoundException) {
            // Limited too: an unknown login that never gets a 429 would tell which accounts exist.
            $key = 'login:'.mb_strtolower(trim($badge->getUserIdentifier()));
        }

        return $this->loginAccountLimiter->create($key);
    }
}
