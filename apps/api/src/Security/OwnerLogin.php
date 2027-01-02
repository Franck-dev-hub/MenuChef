<?php

declare(strict_types=1);

namespace App\Security;

use App\Security\External\ExternalCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;

// A login its owner just made: not a remembered browser, nor the token of an app.
final class OwnerLogin
{
    public static function is(Passport $passport): bool
    {
        return $passport->hasBadge(PasswordCredentials::class) || $passport->hasBadge(ExternalCredentials::class);
    }
}
