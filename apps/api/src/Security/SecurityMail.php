<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Mime\Email;

/**
 * The mails that tell an account what happened to it: plain text, one sentence per line.
 */
final class SecurityMail
{
    public const string NEW_DEVICE = 'new_device';
    public const string PASSWORD_CHANGED = 'password_changed';
    public const string TWO_FACTOR_OFF = 'two_factor_off';
    public const string DELETION_SCHEDULED = 'deletion_scheduled';
    public const string INACTIVE = 'inactive';

    private const array TEXTS = [
        'fr' => [
            self::NEW_DEVICE => ['Nouvelle connexion', "Depuis %s.\nPas vous ? Changez votre mot de passe."],
            self::PASSWORD_CHANGED => ['Mot de passe changé', 'Pas vous ? Réinitialisez-le sur %s.'],
            self::TWO_FACTOR_OFF => ['Double authentification coupée', 'Pas vous ? Changez votre mot de passe sur %s.'],
            self::DELETION_SCHEDULED => ['Suppression prévue', "Compte supprimé le %s.\nSe connecter avant annule."],
            self::INACTIVE => ['Compte inutilisé', "Supprimé le %s.\nSe connecter avant le garde."],
        ],
        'es' => [
            self::NEW_DEVICE => ['Nuevo inicio de sesión', "Desde %s.\n¿No has sido tú? Cambia tu contraseña."],
            self::PASSWORD_CHANGED => ['Contraseña cambiada', '¿No has sido tú? Restablécela en %s.'],
            self::TWO_FACTOR_OFF => ['Doble autenticación desactivada', '¿No has sido tú? Cambia tu contraseña en %s.'],
            self::DELETION_SCHEDULED => ['Eliminación prevista', "Cuenta eliminada el %s.\nIniciar sesión antes la cancela."],
            self::INACTIVE => ['Cuenta sin usar', "Eliminada el %s.\nIniciar sesión antes la conserva."],
        ],
        'it' => [
            self::NEW_DEVICE => ['Nuovo accesso', "Da %s.\nNon sei stato tu? Cambia la password."],
            self::PASSWORD_CHANGED => ['Password cambiata', 'Non sei stato tu? Reimpostala su %s.'],
            self::TWO_FACTOR_OFF => ['Doppia autenticazione disattivata', 'Non sei stato tu? Cambia la password su %s.'],
            self::DELETION_SCHEDULED => ['Eliminazione prevista', "Account eliminato il %s.\nAccedere prima la annulla."],
            self::INACTIVE => ['Account inutilizzato', "Eliminato il %s.\nAccedere prima lo conserva."],
        ],
        'en' => [
            self::NEW_DEVICE => ['New sign-in', "From %s.\nNot you? Change your password."],
            self::PASSWORD_CHANGED => ['Password changed', 'Not you? Reset it on %s.'],
            self::TWO_FACTOR_OFF => ['Two-factor off', 'Not you? Change your password on %s.'],
            self::DELETION_SCHEDULED => ['Deletion scheduled', "Account deleted on %s.\nLogging in before cancels it."],
            self::INACTIVE => ['Unused account', "Deleted on %s.\nLogging in before keeps it."],
        ],
    ];

    public static function build(string $type, string $from, string $to, string $value, string $language): Email
    {
        [$subject, $body] = (self::TEXTS[substr($language, 0, 2)] ?? self::TEXTS['en'])[$type];

        return (new Email())
            ->from($from)
            ->to($to)
            ->subject($subject)
            ->text(\sprintf($body, $value));
    }
}
