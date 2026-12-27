<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Mime\Email;

/**
 * Plain text, in the language of the page that asked, as ResetMail.
 */
final class EmailChangeMail
{
    private const array CONFIRM = [
        'fr' => [
            'subject' => 'Confirmer votre nouvelle adresse',
            'body' => "Bonjour,\n\nPour utiliser cette adresse sur votre compte, ouvrez ce lien dans l'heure :\n\n%s\n\nSi vous n'avez rien demandé, ignorez ce message : votre compte ne change pas.",
        ],
        'es' => [
            'subject' => 'Confirmar tu nueva dirección',
            'body' => "Hola:\n\nPara usar esta dirección en tu cuenta, abre este enlace antes de una hora:\n\n%s\n\nSi no has pedido nada, ignora este mensaje: tu cuenta no cambia.",
        ],
        'it' => [
            'subject' => 'Confermare il nuovo indirizzo',
            'body' => "Ciao,\n\nPer usare questo indirizzo sul tuo account, apri questo link entro un'ora:\n\n%s\n\nSe non hai chiesto nulla, ignora questo messaggio: il tuo account non cambia.",
        ],
        'en' => [
            'subject' => 'Confirm your new email',
            'body' => "Hello,\n\nTo use this address for your account, open this link within the hour:\n\n%s\n\nIf you asked for nothing, ignore this message: your account stays the same.",
        ],
    ];

    private const array NOTICE = [
        'fr' => [
            'subject' => "Changement d'adresse demandé",
            'body' => "Bonjour,\n\nQuelqu'un a demandé à remplacer l'adresse de votre compte par %s.\n\nSi ce n'est pas vous, changez votre mot de passe tout de suite : l'adresse ne change pas tant que le lien envoyé à la nouvelle n'est pas ouvert.",
        ],
        'es' => [
            'subject' => 'Cambio de dirección solicitado',
            'body' => "Hola:\n\nAlguien ha pedido cambiar la dirección de tu cuenta por %s.\n\nSi no has sido tú, cambia tu contraseña ahora: la dirección no cambia mientras no se abra el enlace enviado a la nueva.",
        ],
        'it' => [
            'subject' => 'Cambio di indirizzo richiesto',
            'body' => "Ciao,\n\nQualcuno ha chiesto di sostituire l'indirizzo del tuo account con %s.\n\nSe non sei stato tu, cambia subito la password: l'indirizzo non cambia finché non viene aperto il link inviato a quello nuovo.",
        ],
        'en' => [
            'subject' => 'Email change asked',
            'body' => "Hello,\n\nSomeone asked to replace your account's email with %s.\n\nIf it was not you, change your password now: the email stays the same until the link sent to the new one is opened.",
        ],
    ];

    public static function confirm(string $from, string $to, string $link, string $language): Email
    {
        return self::build(self::CONFIRM, $from, $to, $link, $language);
    }

    public static function notice(string $from, string $to, string $newEmail, string $language): Email
    {
        return self::build(self::NOTICE, $from, $to, $newEmail, $language);
    }

    /**
     * @param array<string, array{subject: string, body: string}> $texts
     */
    private static function build(array $texts, string $from, string $to, string $value, string $language): Email
    {
        $text = $texts[substr($language, 0, 2)] ?? $texts['en'];

        return (new Email())
            ->from($from)
            ->to($to)
            ->subject($text['subject'])
            ->text(\sprintf($text['body'], $value));
    }
}
