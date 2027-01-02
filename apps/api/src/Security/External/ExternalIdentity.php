<?php

declare(strict_types=1);

namespace App\Security\External;

final readonly class ExternalIdentity
{
    /**
     * @param string      $subject       its id at the provider, the only thing that recognises it
     * @param string|null $verifiedEmail null when the provider does not call it verified
     * @param string      $name          shown to its owner in the settings, such as the address
     */
    public function __construct(
        public string $provider,
        public string $subject,
        public ?string $verifiedEmail,
        public string $name,
    ) {
    }
}
