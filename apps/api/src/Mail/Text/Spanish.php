<?php

declare(strict_types=1);

namespace App\Mail\Text;

final class Spanish
{
    public const array COMMON = [
        'footer' => 'Recibes este correo porque tienes una cuenta en {name}.',
        'fallback' => '¿El botón no funciona? Copia este enlace:',
        'preprod' => 'Preprod: correo de prueba',
        'zone' => 'hora de {city}',
        'colon' => ': ',
    ];

    public const array MAILS = [
        'verify_email' => [
            'subject' => 'Confirmar tu dirección',
            'title' => 'Confirma tu dirección',
            'text' => 'Tu cuenta está creada. Confirma que esta dirección es la tuya.',
            'facts' => ['Cuenta' => '{account}', 'Enlace válido' => '24 horas'],
            'button' => 'Confirmar mi dirección',
            'note' => '¿No has creado esta cuenta? No confirmes nada.',
        ],
        'code' => [
            'subject' => 'Tu código',
            'title' => 'Este es tu código',
            'text' => 'Introduce este código en la app para continuar.',
            'facts' => ['Válido' => '10 minutos'],
            'button' => '',
            'note' => '¿No has sido tú? No le des este código a nadie.',
        ],
        'reset_password' => [
            'subject' => 'Elegir una nueva contraseña',
            'title' => 'Elige una nueva contraseña',
            'text' => 'Has pedido cambiar tu contraseña.',
            'facts' => ['Enlace válido' => '1 hora'],
            'button' => 'Elegir una contraseña',
            'note' => '¿No has pedido nada? Ignora este correo, tu contraseña no cambia.',
        ],
        'email_change' => [
            'subject' => 'Confirmar tu nueva dirección',
            'title' => 'Confirma tu nueva dirección',
            'text' => 'Tu cuenta usará esta dirección en cuanto la confirmes.',
            'facts' => ['Nueva dirección' => '{email}', 'Enlace válido' => '1 hora'],
            'button' => 'Confirmar esta dirección',
            'note' => '¿No has pedido nada? Ignora este correo, la cuenta no cambia.',
        ],
        'email_change_notice' => [
            'subject' => 'Cambio de dirección solicitado',
            'title' => 'Tu dirección va a cambiar',
            'text' => 'Alguien ha pedido sustituir la dirección de tu cuenta. Nada cambia mientras la nueva no esté confirmada.',
            'facts' => ['Dirección actual' => '{account}', 'Nueva dirección' => '{email}'],
            'button' => 'Cambiar mi contraseña',
            'note' => '¿Has sido tú? No tienes nada que hacer aquí. Si no, cambia tu contraseña ahora mismo.',
        ],
        'external_link' => [
            'subject' => 'Vincular {provider} a tu cuenta',
            'title' => 'Vincula {provider} a tu cuenta',
            'text' => 'Después podrás iniciar sesión con {provider}.',
            'facts' => ['Cuenta' => '{account}', 'Enlace válido' => '1 hora'],
            'button' => 'Vincular {provider}',
            'note' => '¿No has sido tú? Ignora este correo.',
        ],
        'external_login_added' => [
            'subject' => 'Acceso añadido',
            'title' => '{provider} abre ahora tu cuenta',
            'text' => 'Puedes iniciar sesión con {provider}.',
            'facts' => ['Añadido' => '{provider}', 'Fecha' => '{date}'],
            'button' => 'Cambiar mi contraseña',
            'note' => '¿No has sido tú? Quita {provider} de tu cuenta y cambia tu contraseña.',
        ],
        'external_login_removed' => [
            'subject' => 'Acceso eliminado',
            'title' => '{provider} ya no abre tu cuenta',
            'text' => 'Inicia sesión con tu contraseña a partir de ahora.',
            'facts' => ['Eliminado' => '{provider}', 'Fecha' => '{date}'],
            'button' => 'Cambiar mi contraseña',
            'note' => '¿No has sido tú? Cambia tu contraseña.',
        ],
        'new_device' => [
            'subject' => 'Nuevo inicio de sesión',
            'title' => 'Nuevo inicio de sesión en tu cuenta',
            'text' => 'Tu cuenta acaba de abrirse en un dispositivo que no conocemos.',
            'facts' => ['Dispositivo' => '{device}', 'Fecha' => '{date}'],
            'button' => 'Cambiar mi contraseña',
            'note' => '¿Has sido tú? No tienes nada que hacer. Si no, cambia tu contraseña.',
        ],
        'password_changed' => [
            'subject' => 'Contraseña cambiada',
            'title' => 'Tu contraseña ha cambiado',
            'text' => 'Usa la nueva la próxima vez que inicies sesión.',
            'facts' => ['Cuenta' => '{account}', 'Fecha' => '{date}'],
            'button' => 'Restablecer mi contraseña',
            'note' => '¿Has sido tú? No tienes nada que hacer. Si no, restablécela ahora mismo.',
        ],
        'two_factor_on' => [
            'subject' => 'Doble autenticación activada',
            'title' => 'La doble autenticación está activada',
            'text' => 'Se te pedirá un código además de tu contraseña.',
            'facts' => ['Cuenta' => '{account}', 'Fecha' => '{date}'],
            'button' => 'Contactarnos',
            'note' => '¿Has sido tú? No tienes nada que hacer. Si no, contáctanos.',
        ],
        'two_factor_off' => [
            'subject' => 'Doble autenticación desactivada',
            'title' => 'La doble autenticación está desactivada',
            'text' => 'Ahora basta tu contraseña para abrir tu cuenta.',
            'facts' => ['Cuenta' => '{account}', 'Fecha' => '{date}'],
            'button' => 'Cambiar mi contraseña',
            'note' => '¿No has sido tú? Cambia tu contraseña ahora mismo.',
        ],
        'deletion_scheduled' => [
            'subject' => 'Eliminación prevista',
            'title' => 'Tu cuenta será eliminada',
            'text' => 'Has pedido eliminarla. Tus datos se irán con ella.',
            'facts' => ['Cuenta' => '{account}', 'Eliminada el' => '{deleted_on}'],
            'button' => 'Conservar mi cuenta',
            'note' => 'Para cancelar, inicia sesión antes de esa fecha. Si no, no tienes nada que hacer.',
        ],
        'paused' => [
            'subject' => 'Cuenta en pausa',
            'title' => 'Tu cuenta está en pausa',
            'text' => 'Hace mucho que no la usas. Por ahora no se elimina nada.',
            'facts' => ['Cuenta' => '{account}'],
            'button' => 'Iniciar sesión',
            'note' => 'Basta con iniciar sesión para reactivarla.',
        ],
        'inactive' => [
            'subject' => 'Cuenta sin usar',
            'title' => 'Tu cuenta va a ser eliminada',
            'text' => 'Hace mucho que no la usas. Inicia sesión antes de esa fecha para conservarla.',
            'facts' => ['Cuenta' => '{account}', 'Eliminada el' => '{deleted_on}'],
            'button' => 'Conservar mi cuenta',
            'note' => 'Si no inicias sesión, la cuenta y sus datos se eliminarán.',
        ],
    ];
}
