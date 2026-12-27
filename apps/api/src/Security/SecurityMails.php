<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\AccountDevice;
use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mailer\MailerInterface;

/**
 * Sends the SecurityMail of an event, in the language of the page that caused it.
 */
final readonly class SecurityMails
{
    public function __construct(
        private MailerInterface $mailer,
        private RequestStack $requests,
        #[Autowire(env: 'DEFAULT_URI')] private string $site,
        #[Autowire(env: 'MAILER_FROM')] private string $from,
        #[Autowire(param: 'app.default_language')] private string $defaultLanguage,
    ) {
    }

    public function newDevice(User $user, AccountDevice|string $device): void
    {
        $this->send(SecurityMail::NEW_DEVICE, $user, \is_string($device) ? $device : self::name($device));
    }

    public function passwordChanged(User $user): void
    {
        $this->send(SecurityMail::PASSWORD_CHANGED, $user, $this->site);
    }

    public function twoFactorOff(User $user): void
    {
        $this->send(SecurityMail::TWO_FACTOR_OFF, $user, $this->site);
    }

    public function deletionScheduled(User $user, \DateTimeImmutable $at): void
    {
        $this->send(SecurityMail::DELETION_SCHEDULED, $user, $at->format('Y-m-d'));
    }

    // Sent by the purge: the request that woke it is someone else's, so its language is not the account's.
    public function inactive(User $user, \DateTimeImmutable $at): void
    {
        $this->send(SecurityMail::INACTIVE, $user, $at->format('Y-m-d'), $this->defaultLanguage);
    }

    public static function name(AccountDevice $device): string
    {
        return implode(', ', array_filter([$device->getBrowser() ?? 'App', $device->getSystem()]));
    }

    private function send(string $type, User $user, string $value, ?string $language = null): void
    {
        $this->mailer->send(SecurityMail::build($type, $this->from, $user->getEmail(), $value, $language ?? $this->language()));
    }

    // The web app sends its language in Accept-Language; a mail sent without a request uses the default.
    private function language(): string
    {
        $header = (string) $this->requests->getMainRequest()?->headers->get('Accept-Language');

        return 1 === preg_match('/^([a-z]{2})\b/', $header, $match) ? $match[1] : $this->defaultLanguage;
    }
}
