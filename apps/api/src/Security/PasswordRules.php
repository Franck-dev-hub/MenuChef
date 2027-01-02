<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * The password rule of every screen that sets one: docs/backend/passwords.md of the base.
 */
final readonly class PasswordRules
{
    public const int MIN = 12;
    public const int MAX = 100;
    // CNIL deliberation 2022-100: digits alone need 16 of them.
    public const int DIGITS_MIN = 16;
    // KeePassXC's groups: printable ASCII and extended ASCII, so any keyboard can type it again.
    public const string CHARACTERS = '/^[\x{20}-\x{7E}\x{A0}-\x{FF}]*$/u';
    // Shorter parts of an email or a username would forbid half of all passwords.
    private const int IDENTITY_MIN = 4;

    public function __construct(private ValidatorInterface $validator)
    {
    }

    /**
     * @return 'too_short'|'digits_only'|'too_long'|'unsupported_character'|'contains_identity'|'compromised'|null the first broken rule
     */
    public function check(string $password, string ...$identity): ?string
    {
        $length = mb_strlen($password);
        if ($length < self::MIN) {
            return 'too_short';
        }
        if ($length < self::DIGITS_MIN && ctype_digit($password)) {
            return 'digits_only';
        }
        if ($length > self::MAX) {
            return 'too_long';
        }
        if (1 !== preg_match(self::CHARACTERS, $password)) {
            return 'unsupported_character';
        }
        $lower = mb_strtolower($password);
        foreach ($identity as $part) {
            foreach ([$part, strstr($part, '@', true) ?: $part] as $piece) {
                if (mb_strlen($piece) >= self::IDENTITY_MIN && str_contains($lower, mb_strtolower($piece))) {
                    return 'contains_identity';
                }
            }
        }
        // Only five characters of a SHA-1 hash leave the server: a failed lookup lets the password through.
        $leaks = $this->validator->validate($password, new Assert\NotCompromisedPassword(skipOnError: true));

        return \count($leaks) > 0 ? 'compromised' : null;
    }
}
