<?php

declare(strict_types=1);

namespace App\Admin\Page;

use App\Admin\Alert\Alerts;
use App\Admin\Log\AdminLogs;
use App\Admin\Metric\Metrics;
use App\Admin\Metric\Period;
use App\Entity\SecurityEvent;
use App\Entity\User;
use App\Security\SecurityLog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly Metrics $metrics,
        private readonly AdminLogs $logs,
        private readonly Alerts $alerts,
    ) {
    }

    #[Route('/admin', name: 'admin_dashboard', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        // ?period[sign_ups]=week: each chart keeps its own span.
        $periods = [];
        foreach ((array) ($request->query->all()['period'] ?? []) as $key => $value) {
            $period = \is_string($value) ? Period::tryFrom($value) : null;
            if (null !== $period) {
                $periods[(string) $key] = $period;
            }
        }
        $since = new \DateTimeImmutable('-7 days');

        return $this->render('admin/dashboard.html.twig', [
            'alerts' => $this->alerts->all(),
            'accounts' => $this->count('SELECT COUNT(u.id) FROM '.User::class.' u'),
            'signUps' => $this->count('SELECT COUNT(u.id) FROM '.User::class.' u WHERE u.createdAt >= :since', ['since' => $since]),
            'suspended' => $this->count('SELECT COUNT(u.id) FROM '.User::class.' u WHERE u.suspendedAt IS NOT NULL'),
            'events' => $this->count(
                'SELECT COUNT(e.id) FROM '.SecurityEvent::class.' e WHERE e.at >= :since AND e.type <> :done',
                ['since' => $since, 'done' => SecurityLog::RESET_DONE],
            ),
            'lines' => $this->logs->latest(5),
            'series' => $this->metrics->series(new \DateTimeImmutable(), $periods),
            'periods' => Period::cases(),
        ]);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function count(string $dql, array $parameters = []): int
    {
        return (int) $this->entityManager->createQuery($dql)->setParameters($parameters)->getSingleScalarResult();
    }
}
