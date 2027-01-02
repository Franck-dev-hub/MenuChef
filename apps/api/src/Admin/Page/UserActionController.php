<?php

declare(strict_types=1);

namespace App\Admin\Page;

use App\Admin\Account\DeviceName;
use App\Entity\AccountDevice;
use App\Entity\AdminLog;
use App\Entity\User;
use App\Security\Admins;
use App\Security\Devices;
use App\Security\PasswordResetLinks;
use App\Security\TwoFactor\TwoFactorCodes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * What an admin changes on an account, each through the entity manager: AdminLogListener logs it there.
 */
#[Route('/admin/user/{id:user<\d{1,9}>}', name: 'admin_user_', methods: ['POST'])]
final class UserActionController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    #[Route('/roles', name: 'roles')]
    public function roles(User $user, Request $request, TwoFactorCodes $codes): RedirectResponse
    {
        $this->denyOwnAccount($user);
        $admin = $request->request->getBoolean('admin');
        // The dialog greys the box out: this stops a hand-made request too.
        if ($admin && !Admins::has($user) && !$codes->isOn($user)) {
            $this->addFlash('danger', 'Not saved: an admin needs 2FA on first.');

            return $this->redirectToRoute('admin_user_show', ['id' => $user->getId()]);
        }
        $admin ? Admins::promote($user) : Admins::demote($user);
        $user->endSessions();

        return $this->saved($user, 'Roles saved: the account is signed out everywhere.');
    }

    #[Route('/suspend', name: 'suspend')]
    public function suspend(User $user): RedirectResponse
    {
        $this->denyOwnAccount($user);
        $user->suspend();

        return $this->saved($user, 'Suspended: the account is signed out and cannot log in.');
    }

    #[Route('/reactivate', name: 'reactivate')]
    public function reactivate(User $user): RedirectResponse
    {
        $user->reactivate();

        return $this->saved($user, 'Reactivated: the account can log in again.');
    }

    #[Route('/end-sessions', name: 'end_sessions')]
    public function endSessions(User $user): RedirectResponse
    {
        $user->endSessions();

        return $this->saved($user, 'Signed out of every browser and app.');
    }

    #[Route('/devices/{device<\d{1,9}>}/sign-out', name: 'sign_out_device')]
    public function signOutDevice(User $user, int $device, Devices $devices): RedirectResponse
    {
        $found = $this->entityManager->getRepository(AccountDevice::class)->findOneBy(['user' => $user, 'id' => $device]) ?? throw $this->createNotFoundException();
        $name = DeviceName::of($found);
        $devices->signOut($user, $device);
        $this->entityManager->persist(new AdminLog((string) $this->getUser()?->getUserIdentifier(), 'update', User::class, (string) $user->getId(), ['device' => [$name, null]]));

        return $this->saved($user, 'Signed out of '.$name.'.');
    }

    // For a lost phone and lost backup codes: the account logs in with its password alone again.
    #[Route('/remove-two-factor', name: 'remove_two_factor')]
    public function removeTwoFactor(User $user, TwoFactorCodes $codes): RedirectResponse
    {
        $this->denyOwnAccount($user);
        $wasAdmin = Admins::has($user);
        $codes->remove($user);
        $user->endSessions();

        return $this->saved($user, $wasAdmin ? '2FA and admin role off: the account is signed out.' : '2FA off: the account is signed out, and can turn it on again.');
    }

    /**
     * @param list<string> $languages
     */
    #[Route('/send-reset-link', name: 'send_reset_link')]
    public function sendResetLink(
        User $user,
        Request $request,
        PasswordResetLinks $links,
        #[Autowire(param: 'app.languages')] array $languages,
    ): RedirectResponse {
        if ($user->isSuspended()) {
            throw new AccessDeniedException('A suspended account gets no reset link.');
        }
        // Symfony answers "en_GB" where the app's pages say "en-GB".
        $links->send($user, str_replace('_', '-', (string) $request->getPreferredLanguage($languages)));

        return $this->saved($user, 'A reset link left for '.$user->getEmail().', valid one hour.');
    }

    #[Route('/delete', name: 'delete')]
    public function delete(User $user, Request $request): RedirectResponse
    {
        $this->denyOwnAccount($user);
        if ($request->request->get('username') !== $user->getUsername()) {
            $this->addFlash('danger', 'Not deleted: the username typed is another one.');

            return $this->redirectToRoute('admin_user_show', ['id' => $user->getId()]);
        }
        $this->entityManager->remove($user);
        $this->entityManager->flush();
        $this->addFlash('success', 'Deleted: '.$user->getUsername().' and its data.');

        return $this->redirectToRoute('admin_user');
    }

    // The buttons hide on one's own account: this stops a hand-made request too.
    private function denyOwnAccount(User $user): void
    {
        if ($user->getUserIdentifier() === $this->getUser()?->getUserIdentifier()) {
            throw new AccessDeniedException('An admin cannot lock out their own account.');
        }
    }

    private function saved(User $user, string $message): RedirectResponse
    {
        $this->entityManager->flush();
        $this->addFlash('success', $message);

        return $this->redirectToRoute('admin_user_show', ['id' => $user->getId()]);
    }
}
