<?php

declare(strict_types=1);

namespace App\Mail\Text;

final class Italian
{
    public const array COMMON = [
        'footer' => 'Ricevi questa e-mail perché hai un account su {name}.',
        'fallback' => 'Il pulsante non funziona? Copia questo link:',
        'preprod' => 'Preprod: e-mail di prova',
        'zone' => 'ora di {city}',
        'colon' => ': ',
    ];

    public const array MAILS = [
        'verify_email' => [
            'subject' => 'Confermare il tuo indirizzo',
            'title' => 'Conferma il tuo indirizzo',
            'text' => 'Il tuo account è stato creato. Conferma che questo indirizzo è il tuo.',
            'facts' => ['Account' => '{account}', 'Link valido' => '24 ore'],
            'button' => 'Conferma il mio indirizzo',
            'note' => 'Non hai creato questo account? Non confermare nulla.',
        ],
        'code' => [
            'subject' => 'Il tuo codice',
            'title' => 'Ecco il tuo codice',
            'text' => "Inserisci questo codice nell'app per continuare.",
            'facts' => ['Valido' => '10 minuti'],
            'button' => '',
            'note' => 'Non sei stato tu? Non dare questo codice a nessuno.',
        ],
        'reset_password' => [
            'subject' => 'Scegliere una nuova password',
            'title' => 'Scegli una nuova password',
            'text' => 'Hai chiesto di cambiare la password.',
            'facts' => ['Link valido' => '1 ora'],
            'button' => 'Scegli una password',
            'note' => 'Non hai chiesto nulla? Ignora questa e-mail, la password non cambia.',
        ],
        'email_change' => [
            'subject' => 'Confermare il nuovo indirizzo',
            'title' => 'Conferma il nuovo indirizzo',
            'text' => "Il tuo account userà questo indirizzo non appena l'avrai confermato.",
            'facts' => ['Nuovo indirizzo' => '{email}', 'Link valido' => '1 ora'],
            'button' => 'Conferma questo indirizzo',
            'note' => "Non hai chiesto nulla? Ignora questa e-mail, l'account non cambia.",
        ],
        'email_change_notice' => [
            'subject' => 'Cambio di indirizzo richiesto',
            'title' => 'Il tuo indirizzo sta per cambiare',
            'text' => "Qualcuno ha chiesto di sostituire l'indirizzo del tuo account. Non cambia nulla finché il nuovo non viene confermato.",
            'facts' => ['Indirizzo attuale' => '{account}', 'Nuovo indirizzo' => '{email}'],
            'button' => 'Cambia la password',
            'note' => 'Sei stato tu? Non devi fare nulla qui. Altrimenti, cambia subito la password.',
        ],
        'external_link' => [
            'subject' => 'Collegare {provider} al tuo account',
            'title' => 'Collega {provider} al tuo account',
            'text' => 'Potrai poi accedere con {provider}.',
            'facts' => ['Account' => '{account}', 'Link valido' => '1 ora'],
            'button' => 'Collega {provider}',
            'note' => 'Non sei stato tu? Ignora questa e-mail.',
        ],
        'external_login_added' => [
            'subject' => 'Accesso aggiunto',
            'title' => '{provider} ora apre il tuo account',
            'text' => 'Puoi accedere con {provider}.',
            'facts' => ['Aggiunto' => '{provider}', 'Data' => '{date}'],
            'button' => 'Cambia la password',
            'note' => 'Non sei stato tu? Rimuovi {provider} dal tuo account e cambia la password.',
        ],
        'external_login_removed' => [
            'subject' => 'Accesso rimosso',
            'title' => '{provider} non apre più il tuo account',
            'text' => 'Da ora accedi con la tua password.',
            'facts' => ['Rimosso' => '{provider}', 'Data' => '{date}'],
            'button' => 'Cambia la password',
            'note' => 'Non sei stato tu? Cambia la password.',
        ],
        'new_device' => [
            'subject' => 'Nuovo accesso',
            'title' => 'Nuovo accesso al tuo account',
            'text' => 'Il tuo account è appena stato aperto su un dispositivo che non conosciamo.',
            'facts' => ['Dispositivo' => '{device}', 'Data' => '{date}'],
            'button' => 'Cambia la password',
            'note' => 'Sei stato tu? Non devi fare nulla. Altrimenti, cambia la password.',
        ],
        'password_changed' => [
            'subject' => 'Password cambiata',
            'title' => 'La tua password è cambiata',
            'text' => 'Usa quella nuova al prossimo accesso.',
            'facts' => ['Account' => '{account}', 'Data' => '{date}'],
            'button' => 'Reimposta la password',
            'note' => 'Sei stato tu? Non devi fare nulla. Altrimenti, reimpostala subito.',
        ],
        'two_factor_on' => [
            'subject' => 'Doppia autenticazione attivata',
            'title' => 'La doppia autenticazione è attiva',
            'text' => 'Ti verrà chiesto un codice oltre alla password.',
            'facts' => ['Account' => '{account}', 'Data' => '{date}'],
            'button' => 'Contattaci',
            'note' => 'Sei stato tu? Non devi fare nulla. Altrimenti, contattaci.',
        ],
        'two_factor_off' => [
            'subject' => 'Doppia autenticazione disattivata',
            'title' => 'La doppia autenticazione è disattivata',
            'text' => 'Ora basta la password per aprire il tuo account.',
            'facts' => ['Account' => '{account}', 'Data' => '{date}'],
            'button' => 'Cambia la password',
            'note' => 'Non sei stato tu? Cambia subito la password.',
        ],
        'deletion_scheduled' => [
            'subject' => 'Eliminazione prevista',
            'title' => 'Il tuo account sarà eliminato',
            'text' => 'Hai chiesto di eliminarlo. I tuoi dati se ne andranno con lui.',
            'facts' => ['Account' => '{account}', 'Eliminato il' => '{deleted_on}'],
            'button' => 'Mantieni il mio account',
            'note' => 'Per annullare, accedi prima di quella data. Altrimenti, non devi fare nulla.',
        ],
        'paused' => [
            'subject' => 'Account in pausa',
            'title' => 'Il tuo account è in pausa',
            'text' => 'Non lo usi da molto tempo. Per ora non viene eliminato nulla.',
            'facts' => ['Account' => '{account}'],
            'button' => 'Accedi',
            'note' => 'Basta un accesso per riattivarlo.',
        ],
        'inactive' => [
            'subject' => 'Account inutilizzato',
            'title' => 'Il tuo account sta per essere eliminato',
            'text' => 'Non lo usi da molto tempo. Accedi prima di quella data per mantenerlo.',
            'facts' => ['Account' => '{account}', 'Eliminato il' => '{deleted_on}'],
            'button' => 'Mantieni il mio account',
            'note' => "Senza un tuo accesso, l'account e i suoi dati saranno eliminati.",
        ],
    ];
}
