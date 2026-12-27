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
        'es' => [
            'subject' => 'Elegir una nueva contraseña',
            'body' => "Hola:\n\nPara elegir una nueva contraseña, abre este enlace antes de una hora:\n\n%s\n\nSi no has pedido nada, ignora este mensaje: tu contraseña no cambia.",
        ],
        'it' => [
            'subject' => 'Scegliere una nuova password',
            'body' => "Ciao,\n\nPer scegliere una nuova password, apri questo link entro un'ora:\n\n%s\n\nSe non hai chiesto nulla, ignora questo messaggio: la password non cambia.",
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
