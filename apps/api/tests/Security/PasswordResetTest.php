<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class PasswordResetTest extends WebTestCase
{
    private const string EMAIL = 'ada@example.com';
    private const string NEW_PASSWORD = 'a brand new long passphrase';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM '.User::class)->execute();
        $user = new User(self::EMAIL, 'ada');
        $user->setPassword($container->get(UserPasswordHasherInterface::class)->hashPassword($user, 'the old long passphrase'));
        $user->verifyEmail();
        $entityManager->persist($user);
        $entityManager->flush();
    }

    public function testTheMailedLinkSetsANewPasswordOnce(): void
    {
        $this->post('/api/auth/password/forgot', ['email' => self::EMAIL, 'language' => 'fr']);
        self::assertResponseStatusCodeSame(204);
        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        self::assertStringContainsString('Choisir un nouveau mot de passe', (string) $email->getSubject());
        $link = $this->linkOf($email);
        self::assertStringContainsString('/fr/reset-password?', $link['url']);

        $this->post('/api/auth/password/reset', $link['query'] + ['password' => self::NEW_PASSWORD]);
        self::assertResponseStatusCodeSame(204);
        $this->post('/api/auth/login', ['login' => self::EMAIL, 'password' => self::NEW_PASSWORD]);
        self::assertResponseIsSuccessful();

        $this->post('/api/auth/password/reset', $link['query'] + ['password' => 'yet another long passphrase']);
        self::assertResponseStatusCodeSame(400);
    }

    public function testTheMailedLinkAlsoVerifiesTheAddress(): void
    {
        self::getContainer()->get(EntityManagerInterface::class)->getConnection()->executeStatement('UPDATE app_user SET email_verified_at = NULL');
        $this->post('/api/auth/password/forgot', ['email' => self::EMAIL]);
        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);

        $this->post('/api/auth/password/reset', $this->linkOf($email)['query'] + ['password' => self::NEW_PASSWORD]);
        $this->post('/api/auth/login', ['login' => self::EMAIL, 'password' => self::NEW_PASSWORD]);

        self::assertResponseIsSuccessful();
    }

    public function testAnUnknownEmailGetsTheSameAnswerAndNoMail(): void
    {
        $this->post('/api/auth/password/forgot', ['email' => 'nobody@example.com']);

        self::assertResponseStatusCodeSame(204);
        self::assertEmailCount(0);
    }

    public function testAForgedLinkIsRefused(): void
    {
        $this->post('/api/auth/password/reset', ['email' => self::EMAIL, 'expires' => time() + 60, 'hash' => 'forged', 'password' => self::NEW_PASSWORD]);

        self::assertResponseStatusCodeSame(400);
    }

    /**
     * @return array{url: string, query: array{email: string, expires: int, hash: string}}
     */
    private function linkOf(Email $email): array
    {
        self::assertSame(1, preg_match('#https?://\S+#', (string) $email->getTextBody(), $match));
        parse_str((string) parse_url($match[0], \PHP_URL_QUERY), $query);
        self::assertIsString($query['email'] ?? null);
        self::assertIsString($query['expires'] ?? null);
        self::assertIsString($query['hash'] ?? null);

        return ['url' => $match[0], 'query' => ['email' => $query['email'], 'expires' => (int) $query['expires'], 'hash' => $query['hash']]];
    }

    /**
     * @param array<string, string|int> $body
     */
    private function post(string $uri, array $body): void
    {
        $this->client->request('POST', $uri, server: ['CONTENT_TYPE' => 'application/json'], content: json_encode($body, \JSON_THROW_ON_ERROR));
    }
}
