<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

// One account, ada, and a browser to act on it.
abstract class AccountTestCase extends WebTestCase
{
    protected const string EMAIL = 'ada@example.com';
    protected const string PASSWORD = 'the old long passphrase';
    protected const string NEW_PASSWORD = 'a brand new long passphrase';

    protected KernelBrowser $client;
    protected User $user;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM '.User::class)->execute();
        $this->user = new User(self::EMAIL, 'ada');
        $this->user->setPassword($container->get(UserPasswordHasherInterface::class)->hashPassword($this->user, self::PASSWORD));
        $this->user->verifyEmail();
        $entityManager->persist($this->user);
        $entityManager->flush();
    }

    /**
     * The first and the last language of the project: a page's, then an account's.
     *
     * @return array{string, string}
     */
    protected static function twoLanguages(): array
    {
        $languages = self::getContainer()->getParameter('app.languages');
        self::assertIsArray($languages);
        $page = reset($languages);
        $own = end($languages);
        self::assertIsString($page);
        self::assertIsString($own);

        return [$page, $own];
    }

    // The test cache is emptied after each request: this one keeps the counts of the limits.
    protected function keepTheCounts(): void
    {
        $this->client->disableReboot();
        self::getContainer()->set('cache.rate_limiter', new class extends ArrayAdapter {
            public function reset(): void
            {
            }
        });
    }

    /**
     * @param array<string, mixed>  $body
     * @param array<string, string> $server
     *
     * @return array<string, mixed>
     */
    protected function json(string $method, string $uri, array $body = [], array $server = []): array
    {
        $this->client->request($method, $uri, server: ['CONTENT_TYPE' => 'application/json', ...$server], content: json_encode($body, \JSON_THROW_ON_ERROR));
        $answer = json_decode((string) $this->client->getResponse()->getContent(), true);

        return \is_array($answer) ? $answer : [];
    }

    /**
     * Asks to move the account signed in, and returns the body its mailed link sends back.
     *
     * @return array{current: string, email: string, expires: int, hash: string}
     */
    protected function askEmailChange(string $to): array
    {
        $this->json('POST', '/api/auth/account/email', ['password' => self::PASSWORD, 'email' => $to]);
        self::assertResponseStatusCodeSame(202);
        $sent = array_filter(self::getMailerMessages(), static fn ($mail): bool => $mail instanceof Email && $mail->getTo()[0]->getAddress() === $to);
        $mail = end($sent);
        self::assertInstanceOf(Email::class, $mail);
        self::assertSame(1, preg_match('#https?://\S+#', (string) $mail->getTextBody(), $match));
        parse_str((string) parse_url($match[0], \PHP_URL_QUERY), $query);
        foreach (['current', 'email', '_expiration', '_hash'] as $name) {
            self::assertIsString($query[$name] ?? null);
        }

        return ['current' => $query['current'], 'email' => $query['email'], 'expires' => (int) $query['_expiration'], 'hash' => $query['_hash']];
    }
}
