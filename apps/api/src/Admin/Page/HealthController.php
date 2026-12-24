<?php

declare(strict_types=1);

namespace App\Admin\Page;

use App\Admin\Advisories;
use App\Admin\Alert\Alert;
use App\Admin\Alert\HealthAlerts;
use App\Admin\Health;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HealthController extends AbstractController
{
    #[Route('/admin/health', name: 'admin_health', methods: ['GET'])]
    public function __invoke(Health $health, Advisories $advisories, HealthAlerts $alerts): Response
    {
        $found = $advisories->found();

        return $this->render('admin/health.html.twig', [
            'checks' => $health->checks(),
            'advisories' => $found,
            'counts' => array_count_values(array_column($found ?? [], 'severity')),
            'problems' => array_map(static fn (Alert $alert): string => lcfirst($alert->label), [...$alerts->alerts(fast: true)]),
        ]);
    }
}
