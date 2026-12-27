<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Mailer\MailerInterface;

/**
 * The link that moves an account to a new email: signed on both addresses, it dies after an hour,
 * or once used, since the current address it names is gone.
 */
final readonly class EmailChangeLinks
{
    private const int LIFETIME = 3600;

    public function __construct(
        private UriSigner $signer,
        private MailerInterface $mailer,
        #[Autowire(env: 'DEFAULT_URI')] private string $site,
        #[Autowire(env: 'MAILER_FROM')] private string $from,
    ) {
    }

    // The new address gets the link, the current one a notice: a stolen session cannot move the account unseen.
    public function send(User $user, string $email, string $language): void
    {
        $signed = $this->signer->sign($this->uri($user->getEmail(), $email), time() + self::LIFETIME);
        $link = rtrim($this->site, '/').'/'.$language.'/confirm-email?'.parse_url($signed, \PHP_URL_QUERY);
        $this->mailer->send(EmailChangeMail::confirm($this->from, $email, $link, $language));
        $this->mailer->send(EmailChangeMail::notice($this->from, $user->getEmail(), $email, $language));
    }

    public function isValid(string $current, string $email, int $expires, string $hash): bool
    {
        $query = http_build_query(['_expiration' => $expires, '_hash' => $hash]);

        return $this->signer->check($this->uri($current, $email).'&'.$query);
    }

    private function uri(string $current, string $email): string
    {
        return rtrim($this->site, '/').'/confirm-email?'.http_build_query(['current' => $current, 'email' => $email]);
    }
}
