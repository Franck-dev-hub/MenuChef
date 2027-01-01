<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\TwoFactor;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\Admins;
use App\Security\TwoFactor\TwoFactorCodes;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

// Dev only, as its bundle: a preprod or prod account comes from app:user:create.
final class DevAccountsFixtures extends Fixture
{
    public const string PASSWORD = 'tabula-dev-password';
    // /admin needs 2FA: add this secret to an authenticator app to get the dev admin's codes.
    public const string TOTP_SECRET = 'TABULADEVADMINTWOFACTORSECRETKEY';

    /**
     * @var list<array{non-empty-string, non-empty-string, list<string>}>
     */
    public const array ACCOUNTS = [
        ['admin@menuchef.test', 'admin', ['ROLE_ADMIN']],
        ['user@menuchef.test', 'user', []],
    ];

    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly TwoFactorCodes $codes,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        foreach (self::ACCOUNTS as [$email, $username, $roles]) {
            // Loaded with --append: an account already there keeps what was done with it.
            $user = $this->users->findOneByEmail($email);
            if (!$user instanceof User) {
                $user = new User($email, $username);
                $user->setRoles($roles);
                $user->setPassword($this->hasher->hashPassword($user, self::PASSWORD));
                $user->verifyEmail();
                $manager->persist($user);
                $manager->flush();
            }
            // Also for a dev admin who turned 2FA off, which took the role away.
            if (\in_array('ROLE_ADMIN', $roles, true) && !$this->codes->of($user) instanceof TwoFactor) {
                Admins::promote($user);
                $this->codes->enable($user, self::TOTP_SECRET);
            }
        }
    }
}
