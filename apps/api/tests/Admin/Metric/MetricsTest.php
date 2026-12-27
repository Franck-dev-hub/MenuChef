<?php

declare(strict_types=1);

namespace App\Tests\Admin\Metric;

use App\Admin\Metric\Metric;
use App\Admin\Metric\Metrics;
use App\Admin\Metric\Period;
use PHPUnit\Framework\TestCase;

final class MetricsTest extends TestCase
{
    public function testAProjectMetricReplacesTheBaseOneInItsPlace(): void
    {
        $metrics = new Metrics([
            self::metric('sign_ups', 'Sign-ups', ['2026-03-31' => 2]),
            self::metric('failed_logins', 'Failed logins', []),
            self::metric('sign_ups', 'Paying sign-ups', ['2026-03-30' => 1, '2026-03-31' => 4]),
            self::metric('orders', 'Orders', ['2026-02-01' => 9]),
        ]);

        $series = $metrics->series(new \DateTimeImmutable('2026-03-31 15:00'));

        self::assertSame(['Paying sign-ups', 'Failed logins', 'Orders'], array_column($series, 'label'));
        self::assertSame([5, 4], [$series[0]['total'], $series[0]['max']]);
        self::assertCount(30, $series[0]['bars']);
        self::assertSame('2026-03-02', $series[0]['bars'][0]['at']->format('Y-m-d'));
        self::assertSame(0, $series[2]['max'], 'A day out of the window is left out.');
    }

    public function testEachChartKeepsItsOwnPeriod(): void
    {
        $metrics = new Metrics([self::metric('orders', 'Orders', ['2025-11' => 3, '2026-03' => 1])]);
        $now = new \DateTimeImmutable('2026-03-31 15:20');

        self::assertCount(24, $metrics->series($now, ['orders' => Period::Day])[0]['bars']);
        self::assertCount(7, $metrics->series($now, ['orders' => Period::Week])[0]['bars']);
        $year = $metrics->series($now, ['orders' => Period::Year])[0]['bars'];
        self::assertCount(12, $year);
        self::assertSame('2025-04-01 00:00', $year[0]['at']->format('Y-m-d H:i'));
        $all = $metrics->series($now, ['orders' => Period::All])[0]['bars'];
        self::assertSame(['2025-11', 3], [$all[0]['at']->format('Y-m'), $all[0]['value']]);
        self::assertCount(5, $all);
    }

    /**
     * @param array<string, int> $daily
     */
    private static function metric(string $key, string $label, array $daily): Metric
    {
        return new readonly class($key, $label, $daily) implements Metric {
            /**
             * @param array<string, int> $values
             */
            public function __construct(private string $name, private string $title, private array $values)
            {
            }

            public function key(): string
            {
                return $this->name;
            }

            public function label(): string
            {
                return $this->title;
            }

            public function counts(?\DateTimeImmutable $since, string $unit): array
            {
                return $this->values;
            }

            public function total(?\DateTimeImmutable $since): int
            {
                return array_sum($this->values);
            }
        };
    }
}
