<?php

declare(strict_types=1);

namespace App\Admin\Alert;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Twig\Attribute\AsTwigFunction;

final readonly class Alerts
{
    /**
     * @param iterable<AlertSource> $sources
     */
    public function __construct(#[AutowireIterator(AlertSource::TAG)] private iterable $sources)
    {
    }

    /**
     * @return list<Alert>
     */
    public function all(bool $fast = false): array
    {
        $alerts = [];
        foreach ($this->sources as $source) {
            foreach ($source->alerts($fast) as $alert) {
                $alerts[] = $alert;
            }
        }

        return $alerts;
    }

    /**
     * @return array<string, int> by route
     */
    #[AsTwigFunction('admin_alert_counts')]
    public function counts(): array
    {
        $counts = [];
        foreach ($this->all(fast: true) as $alert) {
            $counts[$alert->route] = ($counts[$alert->route] ?? 0) + $alert->count;
        }

        return $counts;
    }
}
