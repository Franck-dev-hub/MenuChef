<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\AccountDevice;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class DevicesTest extends WebTestCase
{
    private const string PASSWORD = 'the old long passphrase';
    private const string FIREFOX = 'Mozilla/5.0 (X11; Linux x86_64; rv:140.0) Gecko/20100101 Firefox/140.0';
    private const string CHROME = 'Mozilla/5.0 (Linux; Android 15) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Mobile Safari/537.36';

    private KernelBrowser $laptop;

    protected function setUp(): void
    {
        $this->laptop = self::createClient();
        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM '.User::class)->execute();
        $user = new User('ada@example.com', 'ada');
        $user->setPassword($container->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD));
        $user->verifyEmail();
        $entityManager->persist($user);
        $entityManager->flush();
    }

    public function testANewDeviceIsMailedAndListedWithoutItsAddress(): void
    {
        $this->call($this->laptop, 'POST', '/api/auth/login', ['login' => 'ada', 'password' => self::PASSWORD], self::FIREFOX);
        self::assertEmailCount(0, message: 'The first device is no news.');
        self::assertNotNull($this->laptop->getCookieJar()->get('device'));

        $phone = $this->other();
        $this->call($phone, 'POST', '/api/auth/login', ['login' => 'ada', 'password' => self::PASSWORD], self::CHROME, 'fr-FR,fr;q=0.9');
        self::assertEmailCount(1);
        $mail = (string) self::getMailerMessage()?->toString();
        self::assertStringContainsString('Nouvelle connexion', $mail);
        self::assertStringContainsString('Chrome, Android', $mail);

        $devices = $this->call($phone, 'GET', '/api/auth/account/devices');
        self::assertSame([['Chrome', 'Android', true], ['Firefox', 'Linux', false]], array_map(
            static fn (array $device): array => [$device['browser'], $device['system'], $device['current']],
            $devices,
        ));
        self::assertArrayNotHasKey('ip', $devices[0]);
    }

    public function testAKnownDeviceIsNoNews(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['username' => 'ada']);
        self::assertInstanceOf(User::class, $user);
        $entityManager->persist(new AccountDevice($user, str_repeat('a', 64), AccountDevice::APP, null, 'Android'));
        $entityManager->flush();

        $this->call($this->laptop, 'POST', '/api/auth/login', ['login' => 'ada', 'password' => self::PASSWORD], self::FIREFOX);
        self::assertEmailCount(1);
        $this->call($this->laptop, 'POST', '/api/auth/logout');
        $this->call($this->laptop, 'POST', '/api/auth/login', ['login' => 'ada', 'password' => self::PASSWORD], self::FIREFOX);
        // The kernel keeps its mail log across these requests: still the one mail of the first login.
        self::assertEmailCount(1);
    }

    public function testSigningOutOneBrowserKeepsTheOthers(): void
    {
        $login = ['login' => 'ada', 'password' => self::PASSWORD];
        $this->call($this->laptop, 'POST', '/api/auth/login', $login, self::FIREFOX);
        $phone = $this->other();
        $this->call($phone, 'POST', '/api/auth/login', $login + ['_remember_me' => true], self::CHROME);
        $tablet = $this->other();
        $this->call($tablet, 'POST', '/api/auth/login', $login, self::CHROME);
        self::assertNotNull($phone->getCookieJar()->get('REMEMBERME'));
        $remembered = clone $phone->getCookieJar()->get('REMEMBERME');

        $phoneId = $this->currentDevice($phone);
        $this->call($this->laptop, 'DELETE', '/api/auth/account/devices/'.$phoneId);
        self::assertSame(204, $this->laptop->getResponse()->getStatusCode());

        $this->call($phone, 'GET', '/api/auth/me');
        self::assertSame(401, $phone->getResponse()->getStatusCode());
        // Put back by hand: a stolen cookie must not open a new session either.
        $phone->getCookieJar()->set($remembered);
        $this->call($phone, 'GET', '/api/auth/me');
        self::assertSame(401, $phone->getResponse()->getStatusCode());

        foreach ([$this->laptop, $tablet] as $client) {
            $this->call($client, 'GET', '/api/auth/me');
            self::assertSame(200, $client->getResponse()->getStatusCode());
        }
        self::assertCount(2, $this->call($this->laptop, 'GET', '/api/auth/account/devices'));

        $this->call($phone, 'POST', '/api/auth/login', $login, self::CHROME);
        self::assertSame(200, $phone->getResponse()->getStatusCode());
    }

    public function testARememberedBrowserStaysSignedIn(): void
    {
        $this->call($this->laptop, 'POST', '/api/auth/login', ['login' => 'ada', 'password' => self::PASSWORD, '_remember_me' => true]);
        $this->laptop->getCookieJar()->expire('MOCKSESSID');

        $this->call($this->laptop, 'GET', '/api/auth/me');

        self::assertResponseIsSuccessful();
    }

    public function testSigningOutAnAppEndsItsToken(): void
    {
        $this->call($this->laptop, 'POST', '/api/auth/login', ['login' => 'ada', 'password' => self::PASSWORD]);
        $app = $this->other();
        $token = $this->call($app, 'POST', '/api/auth/token', ['login' => 'ada', 'password' => self::PASSWORD], self::CHROME)['token'];
        self::assertIsString($token);
        $me = static function () use ($app, $token): int {
            $app->request('GET', '/api/auth/me', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);

            return $app->getResponse()->getStatusCode();
        };
        self::assertSame(200, $me());

        $devices = $this->call($this->laptop, 'GET', '/api/auth/account/devices');
        $id = array_column($devices, 'id', 'kind')[AccountDevice::APP];
        $this->call($this->laptop, 'DELETE', '/api/auth/account/devices/'.$id);

        self::assertSame(401, $me());
    }

    public function testNoOneSignsOutTheDeviceOfAnother(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $bob = new User('bob@example.com', 'bob');
        $device = new AccountDevice($bob, str_repeat('b', 64), AccountDevice::WEB, 'Firefox', 'Linux');
        $entityManager->persist($bob);
        $entityManager->persist($device);
        $entityManager->flush();
        $this->call($this->laptop, 'POST', '/api/auth/login', ['login' => 'ada', 'password' => self::PASSWORD]);

        $this->call($this->laptop, 'DELETE', '/api/auth/account/devices/'.$device->getId());

        self::assertResponseStatusCodeSame(404);
    }

    public function testTheExportAsksThePasswordAndHoldsEveryPart(): void
    {
        $this->call($this->laptop, 'POST', '/api/auth/login', ['login' => 'ada', 'password' => self::PASSWORD], self::FIREFOX);

        $this->call($this->laptop, 'POST', '/api/auth/account/export', ['password' => 'wrong']);
        self::assertResponseStatusCodeSame(400);
        $export = $this->call($this->laptop, 'POST', '/api/auth/account/export', ['password' => self::PASSWORD]);

        self::assertResponseHeaderSame('Content-Disposition', 'attachment; filename=ada-data.json');
        self::assertSame('ada', $export['account']['username'] ?? null);
        self::assertSame('Firefox', $export['devices'][0]['browser'] ?? null);
        self::assertContains('data_exported', array_column($export['securityLog'] ?? [], 'type'));
    }

    public function testANewPasswordIsMailed(): void
    {
        $this->call($this->laptop, 'POST', '/api/auth/login', ['login' => 'ada', 'password' => self::PASSWORD], self::FIREFOX);
        $this->call($this->laptop, 'POST', '/api/auth/account/password', ['current' => self::PASSWORD, 'password' => 'a brand new long passphrase']);

        self::assertEmailCount(1);
        self::assertStringContainsString('Password changed', (string) self::getMailerMessage()?->toString());
    }

    private function currentDevice(KernelBrowser $client): int
    {
        $current = array_column($this->call($client, 'GET', '/api/auth/account/devices'), 'id', 'current')[true];
        self::assertIsInt($current);

        return $current;
    }

    private function other(): KernelBrowser
    {
        // Its own cookie jar: a clone would share the laptop's.
        $client = self::getContainer()->get('test.client');
        \assert($client instanceof KernelBrowser);

        return $client;
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<mixed>
     */
    private function call(KernelBrowser $client, string $method, string $uri, array $body = [], string $agent = self::FIREFOX, string $language = 'en-GB'): array
    {
        $client->request($method, $uri, server: ['CONTENT_TYPE' => 'application/json', 'HTTP_USER_AGENT' => $agent, 'HTTP_ACCEPT_LANGUAGE' => $language], content: json_encode($body, \JSON_THROW_ON_ERROR));
        $answer = json_decode((string) $client->getResponse()->getContent(), true);

        return \is_array($answer) ? $answer : [];
    }
}
