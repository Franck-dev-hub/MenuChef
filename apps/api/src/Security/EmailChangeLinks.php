<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Mail\AccountMail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\UriSigner;

/**
 * The link that moves an account to a new email: it dies after an hour, or as soon as the account's
 * password, address or sessions change.
 */
final readonly class EmailChangeLinks
{
    private const int LIFETIME = 3600;

    public function __construct(
        private UriSigner $signer,
        private AccountMail $mail,
        private AccountLanguage $languages,
        #[Autowire(env: 'DEFAULT_URI')] private string $site,
    ) {
    }

    // The new address gets the link, the current one a notice: a stolen session cannot move the account unseen.
    public function send(User $user, string $email, string $language): void
    {
        $language = $this->languages->of($user, $language);
        $signed = $this->signer->sign($this->uri($user->getEmail(), $email), time() + self::LIFETIME, self::state($user));
        $link = rtrim($this->site, '/').'/'.$language.'/confirm-email?'.parse_url($signed, \PHP_URL_QUERY);
        $this->mail->send(AccountMail::EMAIL_CHANGE, $language, $email, ['{email}' => $email], $link);
        $this->mail->send(AccountMail::EMAIL_CHANGE_NOTICE, $language, $user->getEmail(), ['{email}' => $email]);
    }

    public function isValid(User $user, string $email, int $expires, string $hash): bool
    {
        $query = http_build_query(['_expiration' => $expires, '_hash' => $hash]);

        return $this->signer->check($this->uri($user->getEmail(), $email).'&'.$query, self::state($user));
    }

    // Two accounts may hold the same address one after the other: a link must only move the one that asked.
    private static function state(User $user): string
    {
        return $user->getPassword().$user->getSessionStamp();
    }

    private function uri(string $current, string $email): string
    {
        return rtrim($this->site, '/').'/confirm-email?'.http_build_query(['current' => $current, 'email' => $email]);
    }
}
