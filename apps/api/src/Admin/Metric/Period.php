<?php

declare(strict_types=1);

namespace App\Admin\Metric;

/** The span a dashboard chart covers, and the bar it counts by. */
enum Period: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';
    case All = 'all';

    public const array FORMATS = ['hour' => 'Y-m-d H', 'day' => 'Y-m-d', 'month' => 'Y-m'];

    /**
     * @return 'hour'|'day'|'month'
     */
    public function unit(): string
    {
        return match ($this) {
            self::Day => 'hour',
            self::Week, self::Month => 'day',
            self::Year, self::All => 'month',
        };
    }

    /** The first bar, null for all: the metric's oldest value then starts the chart. */
    public function since(\DateTimeImmutable $now): ?\DateTimeImmutable
    {
        return match ($this) {
            self::Day => $now->setTime((int) $now->format('H'), 0)->modify('-23 hours'),
            self::Week => $now->setTime(0, 0)->modify('-6 days'),
            self::Month => $now->setTime(0, 0)->modify('-29 days'),
            self::Year => $now->modify('first day of this month')->setTime(0, 0)->modify('-11 months'),
            self::All => null,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Day => 'Last 24 hours',
            self::Week => 'Last 7 days',
            self::Month => 'Last 30 days',
            self::Year => 'Last 12 months',
            self::All => 'All time',
        };
    }
}
