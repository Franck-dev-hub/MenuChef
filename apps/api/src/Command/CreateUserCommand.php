<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

// For the first admin, or an account made for someone: the password is shown once.
#[AsCommand(name: 'app:user:create', description: 'Create an account with a random password')]
final readonly class CreateUserCommand
{
    private const string ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    private const int PASSWORD_LENGTH = 16;

    public function __construct(
        private UserRepository $users,
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $hasher,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Email address, the login')] string $email,
        #[Argument(description: 'Username, shown in the account panel')] string $username,
        #[Option(description: 'Give the ROLE_ADMIN role')] bool $admin = false,
    ): int {
        $email = mb_strtolower(trim($email));
        if ('' === $email || false === filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            $io->error('Not a valid email address.');

            return Command::INVALID;
        }
        $username = mb_strtolower(trim($username));
        if (1 !== preg_match('/^[a-z0-9._-]{3,30}$/', $username)) {
            $io->error('A username has 3 to 30 letters, digits, dots, dashes or underscores.');

            return Command::INVALID;
        }
        if ($this->users->findOneByUsername($username) instanceof User) {
            $io->error(\sprintf('The username %s is taken.', $username));

            return Command::FAILURE;
        }
        if ($this->users->findOneByEmail($email) instanceof User) {
            $io->error(\sprintf('An account already exists for %s.', $email));

            return Command::FAILURE;
        }

        $password = self::randomPassword();
        $user = new User($email, $username);
        $user->setRoles($admin ? ['ROLE_ADMIN'] : []);
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(\sprintf('Account created for %s.', $email));
        $io->writeln(\sprintf('Password, shown once: <info>%s</info>', $password));

        return Command::SUCCESS;
    }

    private static function randomPassword(): string
    {
        $password = '';
        for ($i = 0; $i < self::PASSWORD_LENGTH; ++$i) {
            $password .= self::ALPHABET[random_int(0, \strlen(self::ALPHABET) - 1)];
        }

        return $password;
    }
}
