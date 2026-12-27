<?php

declare(strict_types=1);

namespace App\Admin\Alert;

use App\Admin\Advisories;
use App\Admin\Health;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(priority: 10)]
final readonly class HealthAlerts implements AlertSource
{
    public function __construct(private Health $health, private Advisories $advisories)
    {
    }

    public function alerts(bool $fast): iterable
    {
        foreach ($this->health->checks() as $check) {
            if (false === $check['ok']) {
                yield new Alert($check['label'], $check['value'], 'admin_health');
            }
        }
        $found = $fast ? $this->advisories->known() : $this->advisories->found();
        if (null !== $found && [] !== $found) {
            yield new Alert('Vulnerabilities', (string) \count($found), 'admin_health');
        }
    }
}
