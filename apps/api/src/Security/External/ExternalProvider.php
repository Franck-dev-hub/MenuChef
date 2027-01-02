<?php

declare(strict_types=1);

namespace App\Security\External;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * An outside account that opens ours, over OAuth 2: an option or a project adds one class for each.
 */
#[AutoconfigureTag]
interface ExternalProvider
{
    // Lowercase letters only: it is stored with each login, and part of the return address.
    public function name(): string;

    public function label(): string;

    public function isOn(): bool;

    // A provider without OpenID Connect ignores the nonce.
    public function authorizationUrl(string $redirectUri, string $state, string $nonce, string $challenge): string;

    /**
     * @throws ExternalProviderFailed
     */
    public function identify(string $code, string $redirectUri, string $nonce, string $verifier): ExternalIdentity;
}
