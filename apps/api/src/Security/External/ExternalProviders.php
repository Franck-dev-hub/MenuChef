<?php

declare(strict_types=1);

namespace App\Security\External;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final readonly class ExternalProviders
{
    /**
     * @param iterable<ExternalProvider> $providers
     */
    public function __construct(
        #[AutowireIterator(ExternalProvider::class)]
        private iterable $providers,
    ) {
    }

    /**
     * @return array<string, ExternalProvider> those with their keys set, by name
     */
    public function on(): array
    {
        $on = [];
        foreach ($this->providers as $provider) {
            if ($provider->isOn()) {
                $on[$provider->name()] = $provider;
            }
        }

        return $on;
    }

    public function get(string $name): ?ExternalProvider
    {
        return $this->on()[$name] ?? null;
    }

    // The name itself for a provider since removed.
    public function label(string $name): string
    {
        return $this->get($name)?->label() ?? ucfirst($name);
    }
}
