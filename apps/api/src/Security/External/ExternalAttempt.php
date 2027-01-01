<?php

declare(strict_types=1);

namespace App\Security\External;

// What we remember while its owner is at the provider.
final readonly class ExternalAttempt
{
    /**
     * @param int|null    $userId    the signed-in account that asked to link, null for a login
     * @param string|null $browser   hash of the cookie of the browser that went to the provider
     * @param string|null $challenge the app's own PKCE challenge, null for the site
     * @param string|null $returnUri where the browser gives the hand back to the app
     */
    public function __construct(
        public string $provider,
        public string $redirectUri,
        public string $nonce,
        public string $verifier,
        public string $language,
        public bool $remember,
        public ?int $userId,
        public ?string $browser,
        public ?string $challenge,
        public ?string $returnUri,
    ) {
    }

    public function in(string $browser): self
    {
        return new self($this->provider, $this->redirectUri, $this->nonce, $this->verifier, $this->language, $this->remember, $this->userId, $browser, $this->challenge, $this->returnUri);
    }
}
