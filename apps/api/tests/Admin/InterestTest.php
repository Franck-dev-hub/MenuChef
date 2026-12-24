<?php

declare(strict_types=1);

namespace App\Tests\Admin;

use App\Audience\FeatureInterests;
use App\Entity\User;
use App\Security\TwoFactor\TwoFactorCodes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

final class InterestTest extends WebTestCase
{
    public function testAnAdminSeesTheInterestRateOfAFeature(): void
    {
        $client = self::createClient();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM '.User::class)->execute();
        $admin = new User('ada@example.com', 'ada');
        $admin->setRoles(['ROLE_ADMIN']);
        $bob = new User('bob@example.com', 'bob');
        $entityManager->persist($admin);
        $entityManager->persist($bob);
        $entityManager->flush();
        self::getContainer()->get(TwoFactorCodes::class)->enable($admin, 'JBSWY3DPEHPK3PXP');
        $interests = self::getContainer()->get(FeatureInterests::class);
        $interests->view($admin, 'recipes', '/dashboard');
        $interests->view($bob, 'recipes', '/dashboard');
        $interests->view($bob, 'recipes', '/search');
        $interests->answer($bob, 'recipes', '/search', true);
        $interests->answer($admin, 'recipes', '/dashboard', false);

        $client->loginUser($admin);
        $crawler = $client->request('GET', '/admin/interest');

        self::assertResponseIsSuccessful();
        self::assertSame(
            [
                'recipes', 'All pages', '3', '2', '1', '1', '50%', '50%',
                'recipes', '/search', '1', '1', '1', '0', '100%', '100%',
                'recipes', '/dashboard', '2', '2', '0', '1', '0%', '0%',
            ],
            $crawler->filter('.table__cell')->each(static fn (Crawler $cell): string => $cell->text()),
        );
    }
}
