<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\Admins;
use App\Security\SecurityLog;
use App\Security\TwoFactor\TwoFactorCodes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

// The way back for a lone admin who lost the phone and the backup codes. It needs a shell on the
// server, which already reads the database and TOTP_KEY: it opens nothing a hacker lacks.
#[AsCommand(name: 'app:two-factor:remove', description: "Turn off an account's 2FA and sign it out")]
final readonly class RemoveTwoFactorCommand
{
    public function __construct(
        private UserRepository $users,
        private TwoFactorCodes $codes,
        private EntityManagerInterface $entityManager,
        private SecurityLog $log,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument(description: 'Email address, the login')] string $email): int
    {
        $user = $this->users->findOneByEmail($email);
        if (!$user instanceof User) {
            $io->error('No account has this email.');

            return Command::FAILURE;
        }
        if (!$this->codes->isOn($user)) {
            $io->note('This account has no 2FA on.');

            return Command::SUCCESS;
        }
        $wasAdmin = Admins::has($user);
        $this->codes->remove($user);
        $user->endSessions();
        $this->entityManager->flush();
        $this->log->record(SecurityLog::TWO_FACTOR_OFF, $user->getEmail());
        $io->success('2FA off for '.$user->getEmail().': it logs in with its password, then turns 2FA on again.');
        if ($wasAdmin) {
            $io->note('The admin role is gone too. Once 2FA is on again: bin/console app:user:promote '.$user->getEmail());
        }

        return Command::SUCCESS;
    }
}
