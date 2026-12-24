<?php

declare(strict_types=1);

namespace App\Admin\Page;

use App\Admin\Maintenance;
use App\Entity\AdminLog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SettingsController extends AbstractController
{
    public const int MESSAGE_LENGTH = 200;

    #[Route('/admin/settings', name: 'admin_settings', methods: ['GET'])]
    public function settings(Maintenance $maintenance): Response
    {
        return $this->render('admin/settings.html.twig', ['notice' => $maintenance->notice()]);
    }

    #[Route('/admin/maintenance', name: 'admin_maintenance', methods: ['POST'])]
    public function switchMaintenance(Request $request, Maintenance $maintenance, EntityManagerInterface $entityManager): RedirectResponse
    {
        $before = self::state($maintenance);
        if ('on' === $request->request->get('maintenance')) {
            // The time of the server, as every date of the back office.
            $until = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $request->request->getString('until'));
            if (false !== $until && $until <= new \DateTimeImmutable()) {
                $this->addFlash('danger', 'Not saved: the return time is already past.');

                return $this->redirectToRoute('admin_settings');
            }
            $maintenance->turnOn(mb_substr(trim($request->request->getString('message')), 0, self::MESSAGE_LENGTH), $until ?: null);
        } else {
            $maintenance->turnOff();
        }
        $this->log($before, self::state($maintenance), $entityManager);

        return $this->redirectToRoute('admin_settings');
    }

    /**
     * A file, not a row: the log listener cannot see it, so the switch writes its own line.
     *
     * @param array<string, bool|string|null> $before
     * @param array<string, bool|string|null> $after
     */
    private function log(array $before, array $after, EntityManagerInterface $entityManager): void
    {
        $changes = [];
        foreach ($after as $name => $value) {
            if ($before[$name] !== $value) {
                $changes[$name] = [$before[$name], $value];
            }
        }
        if ([] !== $changes) {
            $entityManager->persist(new AdminLog((string) $this->getUser()?->getUserIdentifier(), 'update', 'maintenance', '-', $changes));
            $entityManager->flush();
        }
    }

    /**
     * @return array{on: bool, message: string, until: string|null}
     */
    private static function state(Maintenance $maintenance): array
    {
        $notice = $maintenance->notice();

        return ['on' => $maintenance->isOn(), 'message' => $notice['message'], 'until' => $notice['until']?->format(\DATE_ATOM)];
    }
}
