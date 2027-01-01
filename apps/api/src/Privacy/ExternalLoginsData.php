<?php

declare(strict_types=1);

namespace App\Privacy;

use App\Entity\ExternalLogin;
use App\Entity\User;
use App\Security\External\ExternalLogins;

final readonly class ExternalLoginsData implements PersonalData
{
    public function __construct(private ExternalLogins $logins)
    {
    }

    public function key(): string
    {
        return 'externalLogins';
    }

    public function export(User $user): array
    {
        return array_map(static fn (ExternalLogin $login): array => [
            'provider' => $login->getProvider(),
            'subject' => $login->getSubject(),
            'name' => $login->getName(),
            'linkedAt' => $login->getCreatedAt()->format(\DATE_ATOM),
        ], array_values($this->logins->of($user)));
    }
}
