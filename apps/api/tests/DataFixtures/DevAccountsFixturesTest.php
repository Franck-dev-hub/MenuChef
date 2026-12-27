<?php

declare(strict_types=1);

namespace App\Tests\DataFixtures;

use App\DataFixtures\DevAccountsFixtures;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class DevAccountsFixturesTest extends KernelTestCase
{
    public function testLoadingTwiceKeepsOneAdminAndOneUser(): void
    {
        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM '.User::class)->execute();
        $fixtures = $container->get(DevAccountsFixtures::class);

        $fixtures->load($entityManager);
        $fixtures->load($entityManager);

        $users = $container->get(UserRepository::class);
        self::assertSame(2, $users->count([]));
        $admin = $users->findOneByEmail('admin@menuchef.test');
        self::assertInstanceOf(User::class, $admin);
        self::assertContains('ROLE_ADMIN', $admin->getRoles());
        $hasher = $container->get(UserPasswordHasherInterface::class);
        self::assertTrue($hasher->isPasswordValid($admin, DevAccountsFixtures::PASSWORD));
    }

    public function testAnAccountAlreadyThereKeepsItsPassword(): void
    {
        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM '.User::class)->execute();
        $user = new User('user@menuchef.test', 'user');
        $user->setPassword('kept');
        $entityManager->persist($user);
        $entityManager->flush();

        $container->get(DevAccountsFixtures::class)->load($entityManager);

        $entityManager->clear();
        self::assertSame('kept', $container->get(UserRepository::class)->findOneByEmail('user@menuchef.test')?->getPassword());
    }
}
