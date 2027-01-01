<?php

declare(strict_types=1);

namespace App\Security\External;

use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\CredentialsInterface;

// The provider vouched for its owner: our own code checked its answer.
final class ExternalCredentials implements CredentialsInterface
{
    public function isResolved(): bool
    {
        return true;
    }
}
