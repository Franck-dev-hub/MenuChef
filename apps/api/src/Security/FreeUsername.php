<?php

declare(strict_types=1);

namespace App\Security;

// A username drawn from an address, for an account opened without choosing one.
final readonly class FreeUsername
{
    private const int MIN = 3;
    private const int MAX = 30;
    private const int TRIES = 50;

    public function __construct(private UsernameRules $rules)
    {
    }

    /**
     * @return non-empty-string
     */
    public function from(string $email): string
    {
        $base = self::base($email);
        for ($number = 1; $number <= self::TRIES; ++$number) {
            $username = self::numbered($base, 1 === $number ? '' : (string) $number);
            if (null === $this->rules->check($username)) {
                return $username;
            }
        }

        // A very common name: counting further would cost a query for each.
        return self::numbered($base, (string) random_int(100_000, 999_999));
    }

    /**
     * @return non-empty-string
     */
    private static function base(string $email): string
    {
        $local = explode('+', explode('@', $email)[0])[0];
        $plain = (string) transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $local);
        $base = substr((string) preg_replace('/[^a-z0-9._-]/', '', $plain), 0, self::MAX);
        if (\strlen($base) >= self::MIN) {
            return $base;
        }

        return '' === $base ? 'user' : 'user-'.$base;
    }

    /**
     * @param non-empty-string $base
     *
     * @return non-empty-string
     */
    private static function numbered(string $base, string $number): string
    {
        return '' === $number ? $base : substr($base, 0, self::MAX - \strlen($number)).$number;
    }
}
