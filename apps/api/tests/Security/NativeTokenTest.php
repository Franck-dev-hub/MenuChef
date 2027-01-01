<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class NativeTokenTest extends WebTestCase
{
    private const string EMAIL = 'ada@example.com';
    private const string PASSWORD = 'correct-horse-battery';
    private const string ORIGIN = 'https://localhost';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM '.User::class)->execute();
        $user = new User(self::EMAIL, 'ada');
        $user->setPassword($container->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD));
        $user->verifyEmail();
        $entityManager->persist($user);
        $entityManager->flush();
    }

    public function testANativeLoginGetsATokenAndNoCookie(): void
    {
        $token = $this->login();

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        self::assertSame([], $this->client->getResponse()->headers->getCookies());
        self::assertStringContainsString('"username":"ada"', (string) $this->client->getResponse()->getContent());
    }

    public function testTheTokenOpensTheAccountWithoutASession(): void
    {
        $this->me($this->login());

        self::assertResponseIsSuccessful();
        self::assertStringContainsString(self::EMAIL, (string) $this->client->getResponse()->getContent());
        self::assertSame([], $this->client->getResponse()->headers->getCookies());
    }

    public function testAWrongPasswordGetsNoToken(): void
    {
        $this->post('/api/auth/token', ['login' => self::EMAIL, 'password' => 'wrong']);

        self::assertResponseStatusCodeSame(401);
        self::assertStringNotContainsString('token', (string) $this->client->getResponse()->getContent());
    }

    public function testAnUnknownTokenIsRefused(): void
    {
        $this->me(str_repeat('a', 64));

        self::assertResponseStatusCodeSame(401);
        self::assertSame('{"error":"not_logged_in"}', $this->client->getResponse()->getContent());
    }

    public function testLogoutRevokesTheToken(): void
    {
        $token = $this->login();

        $this->post('/api/auth/logout', [], $token);
        self::assertResponseStatusCodeSame(204);

        $this->me($token);
        self::assertResponseStatusCodeSame(401);
    }

    public function testANewPasswordEndsEveryToken(): void
    {
        $token = $this->login();
        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => self::EMAIL]);
        \assert($user instanceof User);
        $user->setPassword($container->get(UserPasswordHasherInterface::class)->hashPassword($user, 'a brand new passphrase'));
        $entityManager->flush();

        $this->me($token);

        self::assertResponseStatusCodeSame(401);
    }

    public function testAWriteFromANativeBuildIsNotTakenForCsrf(): void
    {
        $this->post('/api/auth/token', ['login' => self::EMAIL, 'password' => self::PASSWORD], server: ['HTTP_SEC_FETCH_SITE' => 'cross-site']);

        self::assertResponseIsSuccessful();
    }

    private function login(): string
    {
        $this->post('/api/auth/token', ['login' => self::EMAIL, 'password' => self::PASSWORD]);
        self::assertResponseIsSuccessful();
        /** @var array{token: string} $body */
        $body = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        return $body['token'];
    }

    private function me(string $token): void
    {
        $this->client->request('GET', '/api/auth/me', server: ['HTTP_ORIGIN' => self::ORIGIN, 'HTTP_AUTHORIZATION' => 'Bearer '.$token]);
    }

    /**
     * @param array<string, string> $body
     * @param array<string, string> $server
     */
    private function post(string $uri, array $body = [], ?string $token = null, array $server = []): void
    {
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_ORIGIN' => self::ORIGIN, ...$server];
        if (null !== $token) {
            $headers['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
        }
        $this->client->request('POST', $uri, server: $headers, content: json_encode($body, \JSON_THROW_ON_ERROR));
    }
}
