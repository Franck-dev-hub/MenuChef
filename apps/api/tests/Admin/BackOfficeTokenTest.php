<?php

declare(strict_types=1);

namespace App\Tests\Admin;

use App\Entity\User;
use App\Security\NativeTokens;
use App\Security\TwoFactor\TwoFactorCodes;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class BackOfficeTokenTest extends WebTestCase
{
    #[TestWith(['/admin/user'])]
    #[TestWith(['/%61dmin/user'])]
    public function testANativeTokenNeverOpensTheBackOffice(string $path): void
    {
        $client = self::createClient();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM '.User::class)->execute();
        $admin = new User('ada@example.com', 'ada');
        $admin->setRoles(['ROLE_ADMIN']);
        $entityManager->persist($admin);
        $entityManager->flush();
        self::getContainer()->get(TwoFactorCodes::class)->enable($admin, 'JBSWY3DPEHPK3PXP');
        $token = self::getContainer()->get(NativeTokens::class)->issue($admin);

        $client->request('GET', $path, server: ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);

        self::assertResponseStatusCodeSame(401);
    }
}
