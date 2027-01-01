<?php

declare(strict_types=1);

namespace App\Security;

final class MailLanguage
{
    /**
     * @param array<mixed> $body
     */
    public static function of(array $body): string
    {
        $language = $body['language'] ?? null;

        return \is_string($language) && 1 === preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $language) ? $language : 'en-GB';
    }
}
