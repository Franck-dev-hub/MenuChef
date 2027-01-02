<?php

declare(strict_types=1);

namespace App\Dev;

use App\DataFixtures\DevAccountsFixtures;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\Admins;
use App\Security\AuthController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

// Signs in without a password: neither the service nor the route may exist outside dev, and only the dev accounts open.
#[When('dev')]
final readonly class DevAccountController implements DevAccounts
{
    public function __construct(
        private UserRepository $users,
        private Security $security,
    ) {
    }

    public function all(): array
    {
        $accounts = [];
        foreach (DevAccountsFixtures::ACCOUNTS as [$email]) {
            $user = $this->users->findOneByEmail($email);
            if ($user instanceof User) {
                // As it is now: the role goes with 2FA, or by hand in the back office.
                $accounts[] = new DevAccount($user->getUsername(), Admins::has($user));
            }
        }

        return $accounts;
    }

    // A null username leaves the browser as a visitor.
    #[Route('/api/_dev/account', name: 'dev_account', methods: ['POST'], env: 'dev')]
    public function __invoke(Request $request): JsonResponse
    {
        $username = $request->toArray()['username'] ?? null;
        if (null !== $username && !\in_array($username, array_column($this->all(), 'username'), true)) {
            return new JsonResponse(['error' => 'unknown_account'], Response::HTTP_NOT_FOUND);
        }
        // Also drops the "remember me" cookie, which would bring the former account back.
        if ($this->security->getUser() instanceof User) {
            $this->security->logout(false);
        }
        $user = \is_string($username) ? $this->users->findOneByUsername($username) : null;
        if (!$user instanceof User) {
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        }
        $this->security->login($user, 'json_login', 'main');

        return new JsonResponse(AuthController::describe($user));
    }
}
