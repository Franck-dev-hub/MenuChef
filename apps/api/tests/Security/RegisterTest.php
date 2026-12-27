<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class RegisterTest extends WebTestCase
{
    private const string PASSWORD = 'a long passphrase of words';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::getContainer()->get(EntityManagerInterface::class)->createQuery('DELETE FROM '.User::class)->execute();
    }

    public function testSignUpCreatesTheAccountAndLogsIn(): void
    {
        $this->register(['username' => 'Ada', 'email' => 'Ada@Example.com', 'password' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(201);

        $this->client->request('GET', '/api/auth/me');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('"username":"ada"', (string) $this->client->getResponse()->getContent());
        self::assertStringContainsString('"email":"ada@example.com"', (string) $this->client->getResponse()->getContent());
    }

    public function testATakenEmailOrUsernameIsSaid(): void
    {
        $this->register(['username' => 'ada', 'email' => 'ada@example.com', 'password' => self::PASSWORD]);
        $this->client->request('POST', '/api/auth/logout');

        $this->register(['username' => 'ADA', 'email' => 'ada@example.com', 'password' => self::PASSWORD]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['errors' => ['username' => 'taken', 'email' => 'taken']], $this->json());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function weakPasswords(): iterable
    {
        yield 'under 16 characters' => ['fifteen chars!!', 'too_short'];
        yield 'over 100 characters' => [str_repeat('a', 101), 'too_long'];
        yield 'an emoji' => ['une phrase de passe 🙂 longue', 'unsupported_character'];
        yield 'holds the username' => ['my name is grace hopper', 'contains_identity'];
        yield 'holds the email local part' => ['grace.hopper rules them all', 'contains_identity'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('weakPasswords')]
    public function testRefusesAPasswordThatBreaksTheRule(string $password, string $error): void
    {
        $this->register(['username' => 'hopper', 'email' => 'grace.hopper@example.com', 'password' => $password]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['errors' => ['password' => $error]], $this->json());
    }

    public function testRefusesAnInvalidUsernameAndEmail(): void
    {
        $this->register(['username' => 'a b', 'email' => 'not-an-email', 'password' => self::PASSWORD]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['errors' => ['username' => 'invalid', 'email' => 'invalid']], $this->json());
    }

    /**
     * @param array<string, string> $body
     */
    private function register(array $body): void
    {
        $this->client->request('POST', '/api/auth/register', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode($body, \JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<mixed>
     */
    private function json(): array
    {
        return (array) json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
