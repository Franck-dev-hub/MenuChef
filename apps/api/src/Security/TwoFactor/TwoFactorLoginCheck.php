<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use App\Entity\TwoFactor;
use App\Entity\User;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;

/**
 * The second step of a password login: the client sends the email and password again, with a code.
 * Each try goes through login_throttling, as a password try does.
 */
// After the password check (priority 0): a wrong password must not learn that 2FA is on.
#[AsEventListener(priority: -10)]
final readonly class TwoFactorLoginCheck
{
    public function __construct(private TwoFactorCodes $codes, private RequestStack $requests)
    {
    }

    public function __invoke(CheckPassportEvent $event): void
    {
        // Only a password login: an app token and a remember-me cookie were earned with a code.
        $passport = $event->getPassport();
        $user = $passport->getUser();
        if (!$passport->hasBadge(PasswordCredentials::class) || !$user instanceof User) {
            return;
        }
        $twoFactor = $this->codes->of($user);
        if (!$twoFactor instanceof TwoFactor || !$twoFactor->isConfirmed()) {
            return;
        }
        $body = json_decode((string) $this->requests->getCurrentRequest()?->getContent(), true);
        $code = \is_array($body) && \is_string($body['code'] ?? null) ? $body['code'] : '';
        if ('' === $code) {
            throw new CodeRefused(CodeRefused::REQUIRED);
        }
        if (!$this->codes->check($twoFactor, $code)) {
            throw new CodeRefused(CodeRefused::INVALID);
        }
    }
}
