<?php

declare(strict_types=1);

namespace App\Admin\Page;

use App\Admin\Account\Accounts;
use App\Admin\Log\AdminLogs;
use App\Entity\AccountDevice;
use App\Entity\SecurityEvent;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class UserController extends AbstractController
{
    public function __construct(
        private readonly Accounts $accounts,
        private readonly AdminLogs $logs,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/admin/user', name: 'admin_user', methods: ['GET'])]
    public function list(Request $request): Response
    {
        return $this->render('admin/users.html.twig', ['list' => $this->accounts->page($request)]);
    }

    #[Route('/admin/user/{id:user<\d{1,9}>}', name: 'admin_user_show', methods: ['GET'])]
    public function show(User $user): Response
    {
        return $this->render('admin/user.html.twig', [
            'account' => $this->accounts->one($user),
            'devices' => $this->entityManager->getRepository(AccountDevice::class)->findBy(['user' => $user], ['lastSeenAt' => 'DESC']),
            'events' => $this->entityManager->getRepository(SecurityEvent::class)->findBy(['email' => $user->getEmail()], ['at' => 'DESC', 'id' => 'DESC'], 5),
            'history' => $this->logs->of($user, 5),
        ]);
    }
}
