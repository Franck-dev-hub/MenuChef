<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Mail\AccountMail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\UriSigner;

// Signed on the password hash: the link dies after a day, or with a new password.
final readonly class EmailVerificationLinks
{
    private const int LIFETIME = 86400;

    public function __construct(
        private UriSigner $signer,
        private AccountMail $mail,
        private AccountLanguage $languages,
        #[Autowire(env: 'DEFAULT_URI')] private string $site,
    ) {
    }

    public function send(User $user, string $language): void
    {
        $language = $this->languages->of($user, $language);
        $signed = $this->signer->sign($this->uri($user->getEmail()), time() + self::LIFETIME, self::state($user));
        $link = rtrim($this->site, '/').'/'.$language.'/verify-email?'.parse_url($signed, \PHP_URL_QUERY);
        $this->mail->send(AccountMail::VERIFY_EMAIL, $language, $user->getEmail(), link: $link);
    }

    public function isValid(User $user, int $expires, string $hash): bool
    {
        $query = http_build_query(['_expiration' => $expires, '_hash' => $hash]);

        return $this->signer->check($this->uri($user->getEmail()).'&'.$query, self::state($user));
    }

    // An address may change accounts after a purge: an old link must not open the next one.
    private static function state(User $user): string
    {
        return $user->getPassword().$user->getSessionStamp();
    }

    private function uri(string $email): string
    {
        return rtrim($this->site, '/').'/verify-email?'.http_build_query(['email' => $email]);
    }
}
