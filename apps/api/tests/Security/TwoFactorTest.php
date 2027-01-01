<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\TwoFactor;
use App\Entity\User;
use App\Security\TwoFactor\TwoFactorCodes;
use Doctrine\ORM\EntityManagerInterface;
use OTPHP\TOTP;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class TwoFactorTest extends WebTestCase
{
    private const string EMAIL = 'ada@example.com';
    private const string PASSWORD = 'correct-horse-battery';
    private const string SECRET = 'JBSWY3DPEHPK3PXP';

    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private User $user;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $container = self::getContainer();
        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->entityManager->createQuery('DELETE FROM '.User::class)->execute();
        $this->user = new User(self::EMAIL, 'ada');
        $this->user->setPassword($container->get(UserPasswordHasherInterface::class)->hashPassword($this->user, self::PASSWORD));
        $this->user->verifyEmail();
        $this->entityManager->persist($this->user);
        $this->entityManager->flush();
    }

    public function testTheScannedSecretTurnsItOnWithTenBackupCodes(): void
    {
        $this->client->loginUser($this->user);
        $setup = $this->json('POST', '/api/auth/two-factor/start', ['password' => self::PASSWORD]);
        self::assertStringStartsWith('otpauth://totp/', $setup['uri']);
        self::assertStringStartsWith('data:image/svg+xml;base64,', $setup['qr']);

        $this->json('POST', '/api/auth/two-factor/confirm', ['code' => '000000']);
        self::assertResponseStatusCodeSame(400);
        $codes = $this->json('POST', '/api/auth/two-factor/confirm', ['code' => self::code($setup['secret'])]);

        self::assertCount(10, $codes['backupCodes']);
        self::assertSame(['on' => true, 'backupCodes' => 10], $this->json('GET', '/api/auth/two-factor'));
    }

    public function testNeitherTheSecretNorTheBackupCodesAreStoredInClear(): void
    {
        $this->client->loginUser($this->user);
        $setup = $this->json('POST', '/api/auth/two-factor/start', ['password' => self::PASSWORD]);
        $codes = $this->json('POST', '/api/auth/two-factor/confirm', ['code' => self::code($setup['secret'])])['backupCodes'];

        $row = $this->entityManager->getConnection()->fetchAssociative('SELECT secret, backup_codes FROM two_factor');
        self::assertIsArray($row);
        self::assertStringNotContainsString($setup['secret'], (string) $row['secret']);
        self::assertStringNotContainsString(str_replace('-', '', $codes[0]), (string) $row['backup_codes']);
        self::assertStringNotContainsString($codes[0], (string) $row['backup_codes']);
    }

    public function testTheLoginAsksForACodeOnlyAfterTheRightPassword(): void
    {
        $this->turnOn();

        $this->login(['password' => 'wrong-password-here']);
        self::assertSame('invalid_credentials', $this->error());
        $this->login();
        self::assertSame('code_required', $this->error());
        $this->login(['code' => '000000']);
        self::assertSame('invalid_code', $this->error());
        $this->login(['code' => self::code(self::SECRET)]);
        self::assertResponseIsSuccessful();
    }

    public function testACodeIsRefusedTheSecondTime(): void
    {
        $this->turnOn();
        $code = self::code(self::SECRET);

        $this->login(['code' => $code]);
        self::assertResponseIsSuccessful();
        $this->client->getCookieJar()->clear();
        $this->login(['code' => $code]);
        self::assertSame('invalid_code', $this->error());
    }

    public function testABackupCodeOpensOnce(): void
    {
        $this->turnOn();
        $twoFactor = $this->entityManager->getRepository(TwoFactor::class)->findOneBy(['user' => $this->user]);
        self::assertInstanceOf(TwoFactor::class, $twoFactor);
        $backup = self::getContainer()->get(TwoFactorCodes::class)->renewBackupCodes($twoFactor)[0];

        $this->login(['code' => strtoupper($backup)]);
        self::assertResponseIsSuccessful();
        $this->client->getCookieJar()->clear();
        $this->login(['code' => $backup]);
        self::assertSame('invalid_code', $this->error());
    }

    public function testTheAppsGetTheirTokenWithACode(): void
    {
        $this->turnOn();

        $this->login([], '/api/auth/token');
        self::assertSame('code_required', $this->error());
        $answer = $this->login(['code' => self::code(self::SECRET)], '/api/auth/token');
        self::assertIsString($answer['token'] ?? null);
    }

    public function testWrongCodesAreThrottledAsWrongPasswords(): void
    {
        $this->turnOn();
        // The test cache is emptied after each request: this one keeps its counts.
        $this->client->disableReboot();
        self::getContainer()->set('cache.rate_limiter', new class extends ArrayAdapter {
            public function reset(): void
            {
            }
        });

        // login_throttling lets 5 tries through, the password ones and the code ones alike.
        for ($try = 0; $try < 6; ++$try) {
            $this->login(['code' => '000000']);
        }

        self::assertResponseStatusCodeSame(429);
    }

    public function testTurningItOffTakesThePasswordAndACode(): void
    {
        $this->turnOn();
        $this->client->loginUser($this->user);

        $this->json('POST', '/api/auth/two-factor/disable', ['password' => self::PASSWORD, 'code' => '000000']);
        self::assertResponseStatusCodeSame(400);
        $this->json('POST', '/api/auth/two-factor/disable', ['password' => 'wrong', 'code' => self::code(self::SECRET)]);
        self::assertResponseStatusCodeSame(400);
        $this->json('POST', '/api/auth/two-factor/disable', ['password' => self::PASSWORD, 'code' => self::code(self::SECRET)]);
        self::assertResponseStatusCodeSame(204);
        self::assertSame(['on' => false, 'backupCodes' => 0], $this->json('GET', '/api/auth/two-factor'));
    }

    private function turnOn(): void
    {
        self::getContainer()->get(TwoFactorCodes::class)->enable($this->user, self::SECRET);
    }

    private static function code(string $secret): string
    {
        return TOTP::createFromSecret($secret, new NativeClock())->now();
    }

    /**
     * @param array<string, string> $body
     *
     * @return array<string, mixed>
     */
    private function login(array $body = [], string $uri = '/api/auth/login'): array
    {
        return $this->json('POST', $uri, $body + ['login' => self::EMAIL, 'password' => self::PASSWORD]);
    }

    /**
     * @param array<string, string> $body
     *
     * @return array<string, mixed>
     */
    private function json(string $method, string $uri, array $body = []): array
    {
        $this->client->request($method, $uri, server: ['CONTENT_TYPE' => 'application/json'], content: json_encode($body, \JSON_THROW_ON_ERROR));
        $answer = json_decode((string) $this->client->getResponse()->getContent(), true);

        return \is_array($answer) ? $answer : [];
    }

    private function error(): string
    {
        $answer = json_decode((string) $this->client->getResponse()->getContent(), true);

        return \is_array($answer) && \is_string($answer['error'] ?? null) ? $answer['error'] : '';
    }
}
