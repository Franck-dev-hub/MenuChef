<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\Admins;
use App\Security\TwoFactor\TwoFactorCodes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

// For the first admin: without 2FA, a stolen password would be enough to turn it on and open /admin.
#[AsCommand(name: 'app:user:promote', description: 'Give the admin role to an account with 2FA on')]
final readonly class PromoteUserCommand
{
    public function __construct(
        private UserRepository $users,
        private TwoFactorCodes $codes,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument(description: 'Email address, the login')] string $email): int
    {
        $user = $this->users->findOneByEmail($email);
        if (!$user instanceof User) {
            $io->error('No account has this email.');

            return Command::FAILURE;
        }
        if (Admins::has($user)) {
            $io->note('This account is already an admin.');

            return Command::SUCCESS;
        }
        if (!$this->codes->isOn($user)) {
            $io->error('This account has no 2FA on: turn it on in Settings, Security, then run this again.');

            return Command::FAILURE;
        }
        Admins::promote($user);
        $user->endSessions();
        $this->entityManager->flush();
        $io->success($user->getEmail().' is an admin: it logs in again to open the back office.');

        return Command::SUCCESS;
    }
}
