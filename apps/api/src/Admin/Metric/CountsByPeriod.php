<?php

declare(strict_types=1);

namespace App\Admin\Metric;

use Doctrine\ORM\Query;

/** For a metric that counts rows by the date of one field. */
trait CountsByPeriod
{
    /**
     * @param Query<mixed, mixed>  $query selects one date per row, for rows since :since
     * @param 'hour'|'day'|'month' $unit
     *
     * @return array<string, int>
     */
    private function countBy(Query $query, ?\DateTimeImmutable $since, string $unit): array
    {
        $counts = [];
        // DQL has no DATE(): the dates come back, mostly as text, and are counted here.
        foreach ($query->setParameter('since', $since ?? new \DateTimeImmutable('@0'))->getSingleColumnResult() as $at) {
            $at = match (true) {
                $at instanceof \DateTimeInterface => $at,
                \is_string($at) => new \DateTimeImmutable($at),
                default => null,
            };
            if ($at instanceof \DateTimeInterface) {
                $key = $at->format(Period::FORMATS[$unit]);
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }
        }

        return $counts;
    }
}
