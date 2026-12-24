<?php

declare(strict_types=1);

namespace auth;

use Castor\Attribute\AsTask;

use function Castor\io;

// The secret of apps/api/src/DataFixtures/DevAccountsFixtures.php: public, so dev only.
const DEV_SECRET = 'TABULADEVADMINTWOFACTORSECRETKEY';

#[AsTask(name: 'code', description: "Show the dev admin's current 2FA code", aliases: ['2fa'])]
function code(): void
{
    $step = intdiv(time(), 30);
    io()->writeln(totp(DEV_SECRET, $step).'  (valid '.(30 - time() % 30).' s more)');
}

/** RFC 6238 on the host: castor has no otphp, and the api container may be down. */
function totp(string $base32, int $step): string
{
    $bits = '';
    foreach (str_split($base32) as $char) {
        $bits .= str_pad(decbin((int) strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567', $char)), 5, '0', \STR_PAD_LEFT);
    }
    $key = implode('', array_map(static fn (string $byte): string => \chr((int) bindec($byte)), str_split(substr($bits, 0, intdiv(\strlen($bits), 8) * 8), 8)));
    $hash = hash_hmac('sha1', pack('J', $step), $key, true);
    $offset = \ord($hash[19]) & 0xF;
    $number = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;

    return str_pad((string) ($number % 1_000_000), 6, '0', \STR_PAD_LEFT);
}
