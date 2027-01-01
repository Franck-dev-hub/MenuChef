<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Mail\AccountMail;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// What an account without a password gives instead: good once, for ten minutes.
final readonly class MailCodes
{
    private const int LIFETIME = 600;

    public function __construct(
        #[Autowire(service: 'sign_in.cache')]
        private CacheItemPoolInterface $pool,
        private AccountMail $mail,
        private AccountLanguage $languages,
    ) {
    }

    // A new code replaces the one before.
    public function send(User $user, string $language): void
    {
        $language = $this->languages->of($user, $language);
        $code = str_pad((string) random_int(0, 999_999), 6, '0', \STR_PAD_LEFT);
        $this->mail->send(AccountMail::CODE, $language, $user->getEmail(), ['{code}' => $code]);
        $this->pool->save($this->pool->getItem(self::key($user))->set(hash('sha256', $code))->expiresAfter(self::LIFETIME));
    }

    // Left in place: the 2FA code that goes with it may still be wrong.
    public function matches(User $user, string $code): bool
    {
        $known = $this->pool->getItem(self::key($user))->get();

        return \is_string($known) && hash_equals($known, hash('sha256', (string) preg_replace('/\s/', '', $code)));
    }

    public function forget(User $user): void
    {
        $this->pool->deleteItem(self::key($user));
    }

    private static function key(User $user): string
    {
        // The stamp too: a code does not outlive the sessions of its account.
        return 'code.'.hash('sha256', $user->getId().'.'.$user->getSessionStamp());
    }
}
