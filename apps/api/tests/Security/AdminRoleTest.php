<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\DataFixtures\DevAccountsFixtures;
use App\Entity\TwoFactor;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\Admins;
use App\Security\TwoFactor\TwoFactorCodes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

// No admin role without 2FA: given only once it is on, gone as soon as it is off.
final class AdminRoleTest extends AccountTestCase
{
    private const string SECRET = 'JBSWY3DPEHPK3PXP';
    private const array LOGIN = ['login' => self::EMAIL, 'password' => self::PASSWORD];

    public function testTheCommandRefusesAnAccountWithout2fa(): void
    {
        self::assertSame(1, $this->promote()->getStatusCode());

        // Started, never confirmed by a first code.
        $this->codes()->start($this->user);
        $refused = $this->promote();

        self::assertSame(1, $refused->getStatusCode());
        self::assertStringContainsString('no 2FA on', $refused->getDisplay());
        self::assertSame(['ROLE_USER'], $this->ada()->getRoles());
    }

    public function testTheCommandPromotesAnAccountWith2faAndSignsItOut(): void
    {
        $this->user->setRoles(['ROLE_EDITOR']);
        $this->codes()->enable($this->user, self::SECRET);
        $stamp = $this->user->getSessionStamp();

        $this->promote()->assertCommandIsSuccessful();

        self::assertSame(['ROLE_EDITOR', 'ROLE_ADMIN', 'ROLE_USER'], $this->ada()->getRoles());
        self::assertNotSame($stamp, $this->ada()->getSessionStamp());
        self::assertStringContainsString('already an admin', $this->promote()->getDisplay());
    }

    public function testTheCommandFailsOnAnUnknownEmail(): void
    {
        self::assertSame(1, $this->promote('nobody@example.com')->getStatusCode());
    }

    public function testAnAdminFromBeforeTheRuleKeepsTheRoleWhileTurning2faOn(): void
    {
        $this->user->setRoles(['ROLE_ADMIN']);

        $this->codes()->start($this->user);

        self::assertTrue(Admins::has($this->ada()));
    }

    public function testABrowserTurningItOffGoesOnWithoutTheRole(): void
    {
        [$login, $disable] = $this->adminWithTwoCodes();
        $this->json('POST', '/api/auth/login', self::LOGIN + ['code' => $login]);
        self::assertContains('ROLE_ADMIN', $this->json('GET', '/api/auth/me')['roles']);

        $this->json('POST', '/api/auth/two-factor/disable', ['password' => self::PASSWORD, 'code' => $disable]);

        self::assertResponseStatusCodeSame(204);
        $me = $this->json('GET', '/api/auth/me');
        self::assertResponseIsSuccessful();
        self::assertSame(['ROLE_EDITOR', 'ROLE_USER'], $me['roles']);
    }

    public function testAnAppTurningItOffGoesOnWithANewToken(): void
    {
        [$login, $disable] = $this->adminWithTwoCodes();
        $token = $this->json('POST', '/api/auth/token', self::LOGIN + ['code' => $login])['token'];
        self::assertIsString($token);

        $new = $this->json('POST', '/api/auth/two-factor/disable', ['password' => self::PASSWORD, 'code' => $disable], ['HTTP_AUTHORIZATION' => 'Bearer '.$token])['token'] ?? null;

        self::assertIsString($new);
        foreach ([$token => 401, $new => 200] as $bearer => $status) {
            $this->json('GET', '/api/auth/me', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$bearer]);
            self::assertResponseStatusCodeSame($status);
        }
        self::assertSame(['ROLE_EDITOR', 'ROLE_USER'], $this->ada()->getRoles());
    }

    public function testTheFixturesGiveTheDevAdminItsRoleBack(): void
    {
        $manager = self::getContainer()->get(EntityManagerInterface::class);
        $fixtures = self::getContainer()->get(DevAccountsFixtures::class);
        $fixtures->load($manager);
        $email = DevAccountsFixtures::ACCOUNTS[0][0];
        $admin = self::getContainer()->get(UserRepository::class)->findOneByEmail($email);
        self::assertInstanceOf(User::class, $admin);
        $this->codes()->remove($admin);
        self::assertFalse(Admins::has($admin));

        $fixtures->load($manager);

        self::assertTrue(Admins::has($admin));
        self::assertTrue($this->codes()->isOn($admin));
    }

    /**
     * @return array{string, string} two backup codes: a TOTP code is refused the second time
     */
    private function adminWithTwoCodes(): array
    {
        $this->user->setRoles(['ROLE_EDITOR', 'ROLE_ADMIN']);
        $this->codes()->enable($this->user, self::SECRET);
        $twoFactor = $this->codes()->of($this->user);
        self::assertInstanceOf(TwoFactor::class, $twoFactor);
        $codes = $this->codes()->renewBackupCodes($twoFactor);

        return [$codes[0], $codes[1]];
    }

    private function promote(string $email = 'Ada@Example.com'): CommandTester
    {
        self::assertNotNull(self::$kernel);
        $tester = new CommandTester(new Application(self::$kernel)->find('app:user:promote'));
        $tester->execute(['email' => $email]);

        return $tester;
    }

    private function codes(): TwoFactorCodes
    {
        return self::getContainer()->get(TwoFactorCodes::class);
    }

    // Read again from the database: only what was saved counts.
    private function ada(): User
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();
        $user = self::getContainer()->get(UserRepository::class)->findOneByEmail(self::EMAIL);
        self::assertInstanceOf(User::class, $user);

        return $user;
    }
}
