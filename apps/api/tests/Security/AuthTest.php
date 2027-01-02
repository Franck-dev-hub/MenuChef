<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AuthTest extends WebTestCase
{
    private const string EMAIL = 'ada@example.com';
    private const string PASSWORD = 'correct-horse-battery';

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

    public function testLoginOpensASessionAndLogoutClosesIt(): void
    {
        $this->post('/api/auth/login', ['login' => self::EMAIL, 'password' => self::PASSWORD]);
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/api/auth/me');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString(self::EMAIL, (string) $this->client->getResponse()->getContent());
        self::assertStringContainsString('"username":"ada"', (string) $this->client->getResponse()->getContent());

        $this->post('/api/auth/logout');
        self::assertResponseStatusCodeSame(204);

        $this->client->request('GET', '/api/auth/me');
        self::assertResponseStatusCodeSame(401);
    }

    public function testTheEmailIgnoresCase(): void
    {
        $this->post('/api/auth/login', ['login' => strtoupper(self::EMAIL), 'password' => self::PASSWORD]);

        self::assertResponseIsSuccessful();
    }

    public function testAWrongPasswordGetsTheSameAnswerAsAnUnknownEmail(): void
    {
        $this->post('/api/auth/login', ['login' => self::EMAIL, 'password' => 'wrong']);
        $wrongPassword = $this->client->getResponse()->getContent();
        $this->post('/api/auth/login', ['login' => 'nobody@example.com', 'password' => 'wrong']);

        self::assertResponseStatusCodeSame(401);
        self::assertSame($wrongPassword, $this->client->getResponse()->getContent());
    }

    public function testRememberMeSetsACookieThatLogoutClears(): void
    {
        $this->post('/api/auth/login', ['login' => self::EMAIL, 'password' => self::PASSWORD, '_remember_me' => true]);
        self::assertFalse($this->rememberMe()?->isCleared() ?? true);

        $this->post('/api/auth/logout');

        self::assertTrue($this->rememberMe()?->isCleared());
    }

    public function testNoRememberMeCookieUnlessAsked(): void
    {
        $this->post('/api/auth/login', ['login' => self::EMAIL, 'password' => self::PASSWORD]);

        self::assertTrue($this->rememberMe()?->isCleared() ?? true);
    }

    public function testAWriteFromAnotherSiteIsRefused(): void
    {
        $this->post('/api/auth/login', ['login' => self::EMAIL, 'password' => self::PASSWORD], ['HTTP_SEC_FETCH_SITE' => 'cross-site']);

        self::assertResponseStatusCodeSame(403);
    }

    private function rememberMe(): ?\Symfony\Component\HttpFoundation\Cookie
    {
        foreach ($this->client->getResponse()->headers->getCookies() as $cookie) {
            if ('REMEMBERME' === $cookie->getName()) {
                return $cookie;
            }
        }

        return null;
    }

    /**
     * @param array<string, string|bool> $body
     * @param array<string, string>      $server
     */
    private function post(string $uri, array $body = [], array $server = []): void
    {
        $this->client->request('POST', $uri, server: ['CONTENT_TYPE' => 'application/json', ...$server], content: json_encode($body, \JSON_THROW_ON_ERROR));
    }
}
