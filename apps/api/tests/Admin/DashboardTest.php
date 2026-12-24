<?php

declare(strict_types=1);

namespace App\Tests\Admin;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\TwoFactor\TwoFactorCodes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class DashboardTest extends WebTestCase
{
    public function testTheBackOfficeNeedsALogin(): void
    {
        $client = self::createClient();
        $client->request('GET', '/admin');
        self::assertResponseStatusCodeSame(401);

        $client->request('GET', '/admin/user');
        self::assertResponseStatusCodeSame(401);
    }

    public function testAnAdminSeesTheEmailOfEachAccount(): void
    {
        $client = self::createClient();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM '.User::class)->execute();
        $admin = new User('ada@example.com', 'ada');
        $admin->setRoles(['ROLE_ADMIN']);
        $entityManager->persist($admin);
        $entityManager->flush();
        self::getContainer()->get(TwoFactorCodes::class)->enable($admin, 'JBSWY3DPEHPK3PXP');

        $client->loginUser($admin);
        $client->request('GET', '/admin/user');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'ada@example.com');
        self::assertSelectorNotExists('a[href*="/logout"]');
    }

    public function testAnAdminWithout2faIsRefusedUntilItIsOn(): void
    {
        $client = self::createClient();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM '.User::class)->execute();
        $admin = new User('ada@example.com', 'ada');
        $admin->setRoles(['ROLE_ADMIN']);
        $entityManager->persist($admin);
        $entityManager->flush();
        $client->loginUser($admin);

        foreach (['/admin', '/admin/user'] as $page) {
            $client->request('GET', $page);
            self::assertResponseStatusCodeSame(403);
        }

        // Each request boots a new kernel: the admin is fetched again from its entity manager.
        $admin = self::getContainer()->get(UserRepository::class)->findOneByEmail('ada@example.com');
        self::assertInstanceOf(User::class, $admin);
        self::getContainer()->get(TwoFactorCodes::class)->enable($admin, 'JBSWY3DPEHPK3PXP');
        foreach (['/admin', '/admin/user'] as $page) {
            $client->request('GET', $page);
            self::assertResponseIsSuccessful();
        }
    }

    public function testAUserWith2faIsStillRefused(): void
    {
        $client = self::createClient();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM '.User::class)->execute();
        $user = new User('bob@example.com', 'bob');
        $entityManager->persist($user);
        $entityManager->flush();
        self::getContainer()->get(TwoFactorCodes::class)->enable($user, 'JBSWY3DPEHPK3PXP');
        $client->loginUser($user);

        foreach (['/admin/user', '/admin/user/export.csv', '/admin/health'] as $page) {
            $client->request('GET', $page);
            self::assertResponseStatusCodeSame(403, $page);
        }
    }
}
