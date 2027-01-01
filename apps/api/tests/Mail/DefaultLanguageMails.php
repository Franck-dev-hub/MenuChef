<?php

declare(strict_types=1);

namespace App\Tests\Mail;

use App\Mail\AccountMail;

/**
 * The mails of an account without a language: their texts change with the default one of the project.
 */
trait DefaultLanguageMails
{
    protected static function subject(string $type): string
    {
        $language = self::getContainer()->getParameter('app.default_language');
        self::assertIsString($language);

        return (string) self::getContainer()->get(AccountMail::class)->build($type, $language, 'b@example.com')->getSubject();
    }
}
