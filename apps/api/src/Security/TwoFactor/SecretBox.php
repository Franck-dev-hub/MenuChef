<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

// Seals the TOTP secrets with TOTP_KEY, outside the database.
final readonly class SecretBox
{
    // Read at first use: a service built while the image warms its cache has no key yet.
    public function __construct(
        #[Autowire(env: 'default::TOTP_KEY')] private ?string $secret,
        #[Autowire(param: 'kernel.environment')] private string $environment,
    ) {
    }

    public function seal(string $plain): string
    {
        $nonce = random_bytes(\SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return base64_encode($nonce.sodium_crypto_secretbox($plain, $nonce, $this->key()));
    }

    public function open(string $sealed): string
    {
        $raw = base64_decode($sealed, true);
        $plain = false === $raw ? false : sodium_crypto_secretbox_open(
            substr($raw, \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            substr($raw, 0, \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            $this->key(),
        );

        return false === $plain ? throw new \RuntimeException('A TOTP secret does not open: TOTP_KEY changed.') : $plain;
    }

    private function key(): string
    {
        $secret = (string) $this->secret;
        // The dev value is public: prod and preprod would seal every secret with a known key.
        if ('' === $secret || ('prod' === $this->environment && ('change-me' === $secret || \strlen($secret) < 32))) {
            throw new \RuntimeException('Set TOTP_KEY in .env.prod.local, from openssl rand -hex 32.');
        }

        return sodium_crypto_generichash($secret, '', \SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
    }
}
