<?php

declare(strict_types=1);

namespace App\Admin\Page;

use App\Admin\Listing\EntityList;
use App\Admin\Listing\ListQuery;
use App\Admin\Listing\ListRequest;
use App\Admin\Log\AdminLogs;
use App\Admin\Log\SecurityEventLabels;
use App\Entity\AdminLog;
use App\Entity\SecurityEvent;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The two logs, which nobody can rewrite: the back office only reads them.
 */
final class LogController extends AbstractController
{
    #[Route('/admin/admin-log', name: 'admin_log', methods: ['GET'])]
    public function admin(Request $request, AdminLogs $logs): Response
    {
        return $this->render('admin/admin-log.html.twig', [
            'list' => $logs->page($request),
            'actions' => $logs->actions(),
            'entities' => $logs->entities(),
        ]);
    }

    #[Route('/admin/admin-log/{id:log<\d{1,9}>}', name: 'admin_log_show', methods: ['GET'])]
    public function entry(AdminLog $log, AdminLogs $logs): Response
    {
        return $this->render('admin/admin-log-entry.html.twig', ['line' => $logs->line($log)]);
    }

    #[Route('/admin/security-log', name: 'admin_security', methods: ['GET'])]
    public function security(Request $request, EntityList $list, SecurityEventLabels $labels, Connection $connection): Response
    {
        $types = array_values(array_filter($connection->fetchFirstColumn('SELECT DISTINCT type FROM security_event'), \is_string(...)));
        $asked = ListRequest::of($request, ['type' => $types], ['at', 'email'], '-at');
        $where = $parameters = [];
        if ('' !== $asked->search) {
            $where[] = '(e.email ILIKE :search OR e.ip ILIKE :search)';
            $parameters['search'] = $asked->pattern();
        }
        if ('' !== $asked->filters['type']) {
            $where[] = 'e.type = :type';
            $parameters['type'] = $asked->filters['type'];
        }

        return $this->render('admin/security-log.html.twig', [
            'list' => $list->page(new ListQuery(SecurityEvent::class, $asked, 'security_event e', 'e.id', $where, $parameters, ['at' => 'e.at', 'email' => 'e.email']), 50),
            'types' => $labels->choices($types),
        ]);
    }
}
