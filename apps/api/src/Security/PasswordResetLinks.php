<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Security\Core\Signature\Exception\ExpiredSignatureException;
use Symfony\Component\Security\Core\Signature\Exception\InvalidSignatureException;
use Symfony\Component\Security\Core\Signature\SignatureHasher;

/**
 * A link signed on the password hash: it dies after an hour, or as soon as the password changes.
 */
final readonly class PasswordResetLinks
{
    private const int LIFETIME = 3600;

    private SignatureHasher $signatures;

    public function __construct(
        private MailerInterface $mailer,
        PropertyAccessorInterface $propertyAccessor,
        #[Autowire(param: 'kernel.secret')] string $secret,
        #[Autowire(env: 'DEFAULT_URI')] private string $site,
        #[Autowire(env: 'MAILER_FROM')] private string $from,
    ) {
        $this->signatures = new SignatureHasher($propertyAccessor, ['password'], $secret, purpose: 'reset_password');
    }

    public function send(User $user, string $language): void
    {
        $expires = time() + self::LIFETIME;
        $link = rtrim($this->site, '/').'/'.$language.'/reset-password?'.http_build_query([
            'email' => $user->getEmail(),
            'expires' => $expires,
            'hash' => $this->signatures->computeSignatureHash($user, $expires),
        ]);
        $this->mailer->send(ResetMail::build($this->from, $user->getEmail(), $link, $language));
    }

    public function isValid(User $user, int $expires, string $hash): bool
    {
        try {
            $this->signatures->verifySignatureHash($user, $expires, $hash);
        } catch (ExpiredSignatureException|InvalidSignatureException) {
            return false;
        }

        return true;
    }
}
