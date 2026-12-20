<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Mime\Email;

/**
 * Plain text, in the language of the page that asked: no template engine for one mail.
 */
final class ResetMail
{
    private const array TEXT = [
        'fr' => [
            'subject' => 'Choisir un nouveau mot de passe',
            'body' => "Bonjour,\n\nPour choisir un nouveau mot de passe, ouvrez ce lien dans l'heure :\n\n%s\n\nSi vous n'avez rien demandé, ignorez ce message : votre mot de passe ne change pas.",
        ],
        'en' => [
            'subject' => 'Choose a new password',
            'body' => "Hello,\n\nTo choose a new password, open this link within the hour:\n\n%s\n\nIf you asked for nothing, ignore this message: your password stays the same.",
        ],
    ];

    public static function build(string $from, string $to, string $link, string $language): Email
    {
        $text = self::TEXT[substr($language, 0, 2)] ?? self::TEXT['en'];

        return (new Email())
            ->from($from)
            ->to($to)
            ->subject($text['subject'])
            ->text(\sprintf($text['body'], $link));
    }
}
