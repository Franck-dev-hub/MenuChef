<?php

declare(strict_types=1);

namespace App\Admin\Metric;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/** The dashboard's charts, a project's metric in place of the base one of the same key. */
final readonly class Metrics
{
    /**
     * @param iterable<Metric> $metrics highest priority first
     */
    public function __construct(#[AutowireIterator(Metric::TAG)] private iterable $metrics)
    {
    }

    /**
     * @param array<string, Period> $periods by metric key, a month when missing
     *
     * @return list<array{key: string, label: string, period: Period, total: int|float, max: int|float, bars: list<array{at: \DateTimeImmutable, value: int|float}>}>
     */
    public function series(\DateTimeImmutable $now, array $periods = []): array
    {
        $chosen = [];
        foreach ($this->metrics as $metric) {
            // A key seen again replaces the metric and keeps its place.
            $chosen[$metric->key()] = $metric;
        }

        $series = [];
        foreach ($chosen as $key => $metric) {
            $period = $periods[$key] ?? Period::Month;
            $unit = $period->unit();
            $since = $period->since($now);
            $counts = $metric->counts($since, $unit);
            $since ??= [] === $counts
                ? $now->modify('first day of this month')->setTime(0, 0)
                : new \DateTimeImmutable(min(array_map(strval(...), array_keys($counts))).('month' === $unit ? '-01' : ''));
            $bars = [];
            for ($at = $since; $at <= $now; $at = $at->modify('+1 '.$unit)) {
                $bars[] = ['at' => $at, 'value' => $counts[$at->format(Period::FORMATS[$unit])] ?? 0];
            }
            $series[] = ['key' => $key, 'label' => $metric->label(), 'period' => $period, 'total' => $metric->total($period->since($now)), 'max' => max([0, ...array_column($bars, 'value')]), 'bars' => $bars];
        }

        return $series;
    }
}
