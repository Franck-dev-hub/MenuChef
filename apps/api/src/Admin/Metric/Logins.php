<?php

declare(strict_types=1);

namespace App\Admin\Metric;

use App\Entity\AccountActivity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/** Accounts that used the app: each counts once per bar, however often it came back. */
#[AsTaggedItem(priority: 20)]
final readonly class Logins implements Metric
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function key(): string
    {
        return 'logins';
    }

    public function label(): string
    {
        return 'Logins';
    }

    public function counts(?\DateTimeImmutable $since, string $unit): array
    {
        $rows = $this->entityManager
            ->createQuery('SELECT IDENTITY(a.user) AS user, a.firstAt AS at FROM '.AccountActivity::class.' a WHERE a.firstAt >= :since')
            ->setParameter('since', $since ?? new \DateTimeImmutable('@0'))
            ->getArrayResult();
        $accounts = [];
        /** @var array{user: int|string, at: \DateTimeInterface|string} $row */
        foreach ($rows as $row) {
            $at = $row['at'] instanceof \DateTimeInterface ? $row['at'] : new \DateTimeImmutable($row['at']);
            $accounts[$at->format(Period::FORMATS[$unit])][(string) $row['user']] = true;
        }

        return array_map(\count(...), $accounts);
    }

    public function total(?\DateTimeImmutable $since): int
    {
        return (int) $this->entityManager
            ->createQuery('SELECT COUNT(DISTINCT IDENTITY(a.user)) FROM '.AccountActivity::class.' a WHERE a.firstAt >= :since')
            ->setParameter('since', $since ?? new \DateTimeImmutable('@0'))
            ->getSingleScalarResult();
    }
}
