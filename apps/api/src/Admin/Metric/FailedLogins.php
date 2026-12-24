<?php

declare(strict_types=1);

namespace App\Admin\Metric;

use App\Entity\SecurityEvent;
use App\Security\SecurityLog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(priority: 10)]
final readonly class FailedLogins implements Metric
{
    use CountsByPeriod;

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function key(): string
    {
        return 'failed_logins';
    }

    public function label(): string
    {
        return 'Failed logins';
    }

    public function counts(?\DateTimeImmutable $since, string $unit): array
    {
        return $this->countBy(
            $this->entityManager
                ->createQuery('SELECT e.at FROM '.SecurityEvent::class.' e WHERE e.at >= :since AND e.type IN (:failed)')
                ->setParameter('failed', [SecurityLog::LOGIN_FAILED, SecurityLog::CODE_FAILED, SecurityLog::LOGIN_THROTTLED]),
            $since,
            $unit,
        );
    }

    public function total(?\DateTimeImmutable $since): int
    {
        return (int) array_sum($this->counts($since, 'month'));
    }
}
