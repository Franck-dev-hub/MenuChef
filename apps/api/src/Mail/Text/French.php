<?php

declare(strict_types=1);

namespace App\Mail\Text;

final class French
{
    public const array COMMON = [
        'footer' => 'Vous recevez ce mail car vous avez un compte sur {name}.',
        'fallback' => 'Le bouton ne marche pas ? Copiez ce lien :',
        'preprod' => 'Preprod : mail de test',
        'zone' => 'heure de {city}',
        'colon' => ' : ',
    ];

    public const array MAILS = [
        'verify_email' => [
            'subject' => 'Confirmer votre adresse',
            'title' => 'Confirmez votre adresse',
            'text' => 'Votre compte est créé. Confirmez que cette adresse est bien la vôtre.',
            'facts' => ['Compte' => '{account}', 'Lien valable' => '24 heures'],
            'button' => 'Confirmer mon adresse',
            'note' => "Vous n'avez pas créé ce compte ? Ne confirmez rien.",
        ],
        'code' => [
            'subject' => 'Votre code',
            'title' => 'Voici votre code',
            'text' => "Saisissez ce code dans l'app pour continuer.",
            'facts' => ['Valable' => '10 minutes'],
            'button' => '',
            'note' => "Ce n'est pas vous ? Ne donnez ce code à personne.",
        ],
        'reset_password' => [
            'subject' => 'Choisir un nouveau mot de passe',
            'title' => 'Choisissez un nouveau mot de passe',
            'text' => 'Vous avez demandé à changer votre mot de passe.',
            'facts' => ['Lien valable' => '1 heure'],
            'button' => 'Choisir un mot de passe',
            'note' => "Vous n'avez rien demandé ? Ignorez ce mail, votre mot de passe ne change pas.",
        ],
        'email_change' => [
            'subject' => 'Confirmer votre nouvelle adresse',
            'title' => 'Confirmez votre nouvelle adresse',
            'text' => "Votre compte utilisera cette adresse dès que vous l'aurez confirmée.",
            'facts' => ['Nouvelle adresse' => '{email}', 'Lien valable' => '1 heure'],
            'button' => 'Confirmer cette adresse',
            'note' => "Vous n'avez rien demandé ? Ignorez ce mail, le compte ne change pas.",
        ],
        'email_change_notice' => [
            'subject' => "Changement d'adresse demandé",
            'title' => 'Votre adresse va changer',
            'text' => "Quelqu'un a demandé à remplacer l'adresse de votre compte. Rien ne change tant que la nouvelle n'est pas confirmée.",
            'facts' => ['Adresse actuelle' => '{account}', 'Nouvelle adresse' => '{email}'],
            'button' => 'Changer mon mot de passe',
            'note' => "C'est bien vous ? Vous n'avez rien à faire ici. Sinon, changez votre mot de passe tout de suite.",
        ],
        'external_link' => [
            'subject' => 'Relier {provider} à votre compte',
            'title' => 'Reliez {provider} à votre compte',
            'text' => 'Vous pourrez ensuite vous connecter avec {provider}.',
            'facts' => ['Compte' => '{account}', 'Lien valable' => '1 heure'],
            'button' => 'Relier {provider}',
            'note' => "Ce n'est pas vous ? Ignorez ce mail.",
        ],
        'external_login_added' => [
            'subject' => 'Connexion ajoutée',
            'title' => '{provider} ouvre maintenant votre compte',
            'text' => 'Vous pouvez vous connecter avec {provider}.',
            'facts' => ['Ajoutée' => '{provider}', 'Date' => '{date}'],
            'button' => 'Changer mon mot de passe',
            'note' => "Ce n'est pas vous ? Retirez {provider} de votre compte et changez votre mot de passe.",
        ],
        'external_login_removed' => [
            'subject' => 'Connexion retirée',
            'title' => "{provider} n'ouvre plus votre compte",
            'text' => 'Connectez-vous maintenant avec votre mot de passe.',
            'facts' => ['Retirée' => '{provider}', 'Date' => '{date}'],
            'button' => 'Changer mon mot de passe',
            'note' => "Ce n'est pas vous ? Changez votre mot de passe.",
        ],
        'new_device' => [
            'subject' => 'Nouvelle connexion',
            'title' => 'Nouvelle connexion à votre compte',
            'text' => "Votre compte vient d'être ouvert sur un appareil que nous ne connaissons pas.",
            'facts' => ['Appareil' => '{device}', 'Date' => '{date}'],
            'button' => 'Changer mon mot de passe',
            'note' => "C'est bien vous ? Vous n'avez rien à faire. Sinon, changez votre mot de passe.",
        ],
        'password_changed' => [
            'subject' => 'Mot de passe changé',
            'title' => 'Votre mot de passe a changé',
            'text' => 'Utilisez le nouveau à votre prochaine connexion.',
            'facts' => ['Compte' => '{account}', 'Date' => '{date}'],
            'button' => 'Réinitialiser mon mot de passe',
            'note' => "C'est bien vous ? Vous n'avez rien à faire. Sinon, réinitialisez-le tout de suite.",
        ],
        'two_factor_on' => [
            'subject' => 'Double authentification activée',
            'title' => 'La double authentification est activée',
            'text' => 'Un code vous sera demandé en plus de votre mot de passe.',
            'facts' => ['Compte' => '{account}', 'Date' => '{date}'],
            'button' => 'Nous contacter',
            'note' => "C'est bien vous ? Vous n'avez rien à faire. Sinon, contactez-nous.",
        ],
        'two_factor_off' => [
            'subject' => 'Double authentification coupée',
            'title' => 'La double authentification est coupée',
            'text' => 'Votre mot de passe suffit maintenant pour ouvrir votre compte.',
            'facts' => ['Compte' => '{account}', 'Date' => '{date}'],
            'button' => 'Changer mon mot de passe',
            'note' => "Ce n'est pas vous ? Changez votre mot de passe tout de suite.",
        ],
        'deletion_scheduled' => [
            'subject' => 'Suppression prévue',
            'title' => 'Votre compte sera supprimé',
            'text' => 'Vous avez demandé sa suppression. Vos données partiront avec lui.',
            'facts' => ['Compte' => '{account}', 'Supprimé le' => '{deleted_on}'],
            'button' => 'Garder mon compte',
            'note' => "Pour annuler, connectez-vous avant cette date. Sinon, vous n'avez rien à faire.",
        ],
        'paused' => [
            'subject' => 'Compte mis en pause',
            'title' => 'Votre compte est en pause',
            'text' => "Vous ne l'utilisez plus depuis longtemps. Rien n'est supprimé pour l'instant.",
            'facts' => ['Compte' => '{account}'],
            'button' => 'Me connecter',
            'note' => 'Une connexion suffit à le réveiller.',
        ],
        'inactive' => [
            'subject' => 'Compte inutilisé',
            'title' => 'Votre compte va être supprimé',
            'text' => "Vous ne l'utilisez plus depuis longtemps. Connectez-vous avant cette date pour le garder.",
            'facts' => ['Compte' => '{account}', 'Supprimé le' => '{deleted_on}'],
            'button' => 'Garder mon compte',
            'note' => 'Sans connexion de votre part, le compte et ses données seront supprimés.',
        ],
    ];
}
