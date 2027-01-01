<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\SecurityEvent;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\SecurityLog;
use App\Security\TwoFactor\TwoFactorCodes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class RemoveTwoFactorCommandTest extends KernelTestCase
{
    public function testItTurnsOffTheCodeAndTheAdminRoleSignsOutAndLogs(): void
    {
        $kernel = self::bootKernel();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM '.SecurityEvent::class)->execute();
        $entityManager->createQuery('DELETE FROM '.User::class)->execute();
        $user = new User('ada@example.com', 'ada');
        $user->setRoles(['ROLE_ADMIN']);
        $entityManager->persist($user);
        $entityManager->flush();
        $codes = self::getContainer()->get(TwoFactorCodes::class);
        $codes->enable($user, 'JBSWY3DPEHPK3PXP');
        $stamp = $user->getSessionStamp();

        $tester = new CommandTester(new Application($kernel)->find('app:two-factor:remove'));
        $tester->execute(['email' => 'Ada@Example.com']);

        $tester->assertCommandIsSuccessful();
        $user = self::getContainer()->get(UserRepository::class)->findOneByEmail('ada@example.com');
        self::assertInstanceOf(User::class, $user);
        self::assertFalse($codes->isOn($user));
        self::assertSame(['ROLE_USER'], $user->getRoles());
        self::assertStringContainsString('app:user:promote', $tester->getDisplay());
        self::assertNotSame($stamp, $user->getSessionStamp());
        self::assertSame(1, $entityManager->getRepository(SecurityEvent::class)->count(['type' => SecurityLog::TWO_FACTOR_OFF]));
    }

    public function testAnUnknownEmailFails(): void
    {
        $tester = new CommandTester(new Application(self::bootKernel())->find('app:two-factor:remove'));

        self::assertSame(1, $tester->execute(['email' => 'nobody@example.com']));
    }
}
