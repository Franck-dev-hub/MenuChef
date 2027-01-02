<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\AccountDevice;
use App\Entity\User;
use App\Mail\AccountMail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Sends the mail of an event, in the account's language, else in the one of the page that caused it.
 */
final readonly class SecurityMails
{
    public function __construct(
        private AccountMail $mail,
        private RequestStack $requests,
        private AccountLanguage $languages,
        #[Autowire(param: 'app.default_language')] private string $defaultLanguage,
    ) {
    }

    public function newDevice(User $user, AccountDevice|string $device): void
    {
        $this->send(AccountMail::NEW_DEVICE, $user, ['{device}' => \is_string($device) ? $device : self::name($device)]);
    }

    public function passwordChanged(User $user): void
    {
        $this->send(AccountMail::PASSWORD_CHANGED, $user);
    }

    public function twoFactorOn(User $user): void
    {
        $this->send(AccountMail::TWO_FACTOR_ON, $user);
    }

    public function twoFactorOff(User $user): void
    {
        $this->send(AccountMail::TWO_FACTOR_OFF, $user);
    }

    public function externalLoginAdded(User $user, string $provider): void
    {
        $this->send(AccountMail::EXTERNAL_LOGIN_ADDED, $user, ['{provider}' => $provider]);
    }

    public function externalLoginRemoved(User $user, string $provider): void
    {
        $this->send(AccountMail::EXTERNAL_LOGIN_REMOVED, $user, ['{provider}' => $provider]);
    }

    public function deletionScheduled(User $user, \DateTimeImmutable $at): void
    {
        $this->send(AccountMail::DELETION_SCHEDULED, $user, ['{deleted_on}' => $at]);
    }

    // This one and the next are sent by the purge: the request that woke it is someone else's, so its language too.
    public function paused(User $user): void
    {
        $this->send(AccountMail::PAUSED, $user, [], $this->defaultLanguage);
    }

    public function inactive(User $user, \DateTimeImmutable $at): void
    {
        $this->send(AccountMail::INACTIVE, $user, ['{deleted_on}' => $at], $this->defaultLanguage);
    }

    public static function name(AccountDevice $device): string
    {
        return implode(', ', array_filter([$device->getBrowser() ?? 'App', $device->getSystem()]));
    }

    /**
     * @param array<string, string|\DateTimeInterface> $values
     */
    private function send(string $type, User $user, array $values = [], ?string $language = null): void
    {
        $this->mail->send($type, $this->languages->of($user, $language ?? $this->language()), $user->getEmail(), $values);
    }

    // The web app sends its own language; a browser coming back from an external login sends its own, such as fr-FR.
    private function language(): string
    {
        $header = (string) $this->requests->getMainRequest()?->headers->get('Accept-Language');

        $language = 1 === preg_match('/^[a-z]{2}(-[A-Z]{2})?/', $header, $match) ? $match[0] : '';

        return $this->languages->known($language) ?? $this->languages->known(substr($language, 0, 2)) ?? $this->defaultLanguage;
    }
}
