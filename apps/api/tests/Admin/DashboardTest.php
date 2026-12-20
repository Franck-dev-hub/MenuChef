<?php

declare(strict_types=1);

namespace App\Tests\Admin;

use App\Entity\User;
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

        $client->loginUser($admin);
        $client->request('GET', '/admin/user');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'ada@example.com');
    }
}
