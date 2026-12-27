<?php

declare(strict_types=1);

namespace App\Admin\Metric;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

// Above a project's metrics, which keep 0: the base ones come first on the dashboard.
#[AsTaggedItem(priority: 30)]
final readonly class SignUps implements Metric
{
    use CountsByPeriod;

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function key(): string
    {
        return 'sign_ups';
    }

    public function label(): string
    {
        return 'Sign-ups';
    }

    public function counts(?\DateTimeImmutable $since, string $unit): array
    {
        return $this->countBy($this->entityManager->createQuery('SELECT u.createdAt FROM '.User::class.' u WHERE u.createdAt >= :since'), $since, $unit);
    }

    public function total(?\DateTimeImmutable $since): int
    {
        return (int) array_sum($this->counts($since, 'month'));
    }
}
