<?php

declare(strict_types=1);

namespace App\Tests\Security\External;

use App\Security\External\ExternalIdentity;
use App\Security\External\ExternalProvider;
use App\Security\External\ExternalProviderFailed;
use App\Security\External\ExternalStore;

// A provider that calls no one: the code it is given is the subject it answers.
final class FakeProvider implements ExternalProvider
{
    public ?string $email = 'ada@example.com';
    private string $asked = '';

    public function name(): string
    {
        return 'fake';
    }

    public function label(): string
    {
        return 'Fake';
    }

    public function isOn(): bool
    {
        return true;
    }

    public function authorizationUrl(string $redirectUri, string $state, string $nonce, string $challenge): string
    {
        $this->asked = $redirectUri.$nonce.$challenge;

        return 'https://fake.example/authorize?'.http_build_query(['redirect_uri' => $redirectUri, 'state' => $state]);
    }

    public function identify(string $code, string $redirectUri, string $nonce, string $verifier): ExternalIdentity
    {
        if ('' === $code || $this->asked !== $redirectUri.$nonce.ExternalStore::challenge($verifier)) {
            throw new ExternalProviderFailed('Not what was asked.');
        }

        return new ExternalIdentity('fake', $code, $this->email, $this->email ?? 'Ada');
    }
}
