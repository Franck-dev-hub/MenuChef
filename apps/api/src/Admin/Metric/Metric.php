<?php

declare(strict_types=1);

namespace App\Admin\Metric;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * One chart of the dashboard: a value per hour, day or month.
 * A project adds its own in src/, and one with the key of a base metric replaces it.
 */
#[AutoconfigureTag(self::TAG)]
interface Metric
{
    public const string TAG = 'app.admin_metric';

    public function key(): string;

    public function label(): string;

    /**
     * @param \DateTimeImmutable|null $since null for all the values kept
     * @param 'hour'|'day'|'month'    $unit
     *
     * @return array<string, int|float> by Period::FORMATS[$unit]: a bar with nothing may be missing
     */
    public function counts(?\DateTimeImmutable $since, string $unit): array;

    /** The headline of the chart: a sum of the bars, or distinct accounts, which a sum would count twice. */
    public function total(?\DateTimeImmutable $since): int|float;
}
