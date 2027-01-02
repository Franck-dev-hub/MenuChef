<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\AccountDeletion;
use App\Entity\User;
use App\Mail\AccountMail;
use App\Security\TwoFactor\TwoFactorCodes;
use App\Tests\Mail\DefaultLanguageMails;
use Doctrine\ORM\EntityManagerInterface;
use OTPHP\TOTP;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AccountTest extends WebTestCase
{
    use DefaultLanguageMails;

    private const string EMAIL = 'ada@example.com';
    private const string NEW_EMAIL = 'lovelace@example.com';
    private const string PASSWORD = 'the old long passphrase';
    private const string NEW_PASSWORD = 'a brand new long passphrase';
    private const string SECRET = 'JBSWY3DPEHPK3PXP';

    private KernelBrowser $client;
    private User $user;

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

    public function testANewPasswordKeepsThisSessionAndEndsTheAppTokens(): void
    {
        $token = $this->json('POST', '/api/auth/token', ['login' => self::EMAIL, 'password' => self::PASSWORD])['token'];
        self::assertIsString($token);
        $this->json('POST', '/api/auth/login', ['login' => self::EMAIL, 'password' => self::PASSWORD]);

        $this->json('POST', '/api/auth/account/password', ['current' => 'wrong', 'password' => self::NEW_PASSWORD]);
        self::assertResponseStatusCodeSame(400);
        $this->json('POST', '/api/auth/account/password', ['current' => self::PASSWORD, 'password' => 'short']);
        self::assertSame(['errors' => ['password' => 'too_short']], $this->answer());
        $this->json('POST', '/api/auth/account/password', ['current' => self::PASSWORD, 'password' => self::NEW_PASSWORD]);
        self::assertResponseStatusCodeSame(204);

        $this->json('GET', '/api/auth/me');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/api/auth/me', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);
        self::assertResponseStatusCodeSame(401);
        $this->json('POST', '/api/auth/token', ['login' => self::EMAIL, 'password' => self::NEW_PASSWORD]);
        self::assertResponseIsSuccessful();
    }

    public function testTheEmailMovesOnlyThroughTheLinkSentToTheNewAddress(): void
    {
        $this->client->loginUser($this->user);
        $this->json('POST', '/api/auth/account/email', ['password' => self::PASSWORD, 'email' => ' Lovelace@Example.com ', 'language' => 'fr']);
        self::assertResponseStatusCodeSame(202);

        $confirm = self::getMailerMessage(0);
        $notice = self::getMailerMessage(1);
        self::assertInstanceOf(Email::class, $confirm);
        self::assertInstanceOf(Email::class, $notice);
        self::assertSame(self::NEW_EMAIL, $confirm->getTo()[0]->getAddress());
        self::assertSame(self::EMAIL, $notice->getTo()[0]->getAddress());
        self::assertStringContainsString(self::NEW_EMAIL, (string) $notice->getTextBody());
        $link = $this->linkOf($confirm);
        self::assertStringContainsString('/fr/confirm-email?', $link['url']);

        $this->json('POST', '/api/auth/email/confirm', ['hash' => 'forged'] + $link['body']);
        self::assertResponseStatusCodeSame(400);
        $this->json('POST', '/api/auth/email/confirm', $link['body']);
        self::assertResponseStatusCodeSame(204);
        $this->json('GET', '/api/auth/me');
        self::assertResponseStatusCodeSame(401);
        $this->json('POST', '/api/auth/login', ['login' => self::NEW_EMAIL, 'password' => self::PASSWORD]);
        self::assertResponseIsSuccessful();

        $this->json('POST', '/api/auth/email/confirm', $link['body']);
        self::assertResponseStatusCodeSame(400);
    }

    public function testTheEmailChangeAsksTheCodeOnceTwoFactorIsOn(): void
    {
        self::getContainer()->get(TwoFactorCodes::class)->enable($this->user, self::SECRET);
        $this->client->loginUser($this->user);

        $this->json('POST', '/api/auth/account/email', ['password' => self::PASSWORD, 'email' => self::NEW_EMAIL]);
        self::assertSame(['error' => 'invalid_code'], $this->answer());
        $this->json('POST', '/api/auth/account/email', ['password' => self::PASSWORD, 'email' => self::NEW_EMAIL, 'code' => TOTP::createFromSecret(self::SECRET, new NativeClock())->now()]);
        self::assertResponseStatusCodeSame(202);
    }

    public function testATakenOrUnchangedEmailIsRefusedWithoutMail(): void
    {
        $this->client->loginUser($this->user);

        $this->json('POST', '/api/auth/account/email', ['password' => self::PASSWORD, 'email' => self::EMAIL]);
        self::assertSame(['errors' => ['email' => 'same']], $this->answer());
        $this->json('POST', '/api/auth/account/email', ['password' => 'wrong', 'email' => self::NEW_EMAIL]);
        self::assertSame(['error' => 'invalid_password'], $this->answer());
        self::assertEmailCount(0);
    }

    public function testANewUsernameIsCheckedThenLogsIn(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist(new User('grace@example.com', 'grace'));
        $entityManager->flush();
        $this->client->loginUser($this->user);

        $this->client->request('GET', '/api/auth/account/username?username=Grace');
        self::assertSame(['error' => 'taken'], $this->answer());
        $this->client->request('GET', '/api/auth/account/username?username=ada');
        self::assertSame(['error' => 'same'], $this->answer());
        $this->client->request('GET', '/api/auth/account/username?username=a@b');
        self::assertSame(['error' => 'invalid'], $this->answer());
        $this->client->request('GET', '/api/auth/account/username?username=countess');
        self::assertSame(['error' => null], $this->answer());

        $this->json('POST', '/api/auth/account/username', ['username' => 'grace']);
        self::assertSame(['errors' => ['username' => 'taken']], $this->answer());
        self::assertSame('countess', $this->json('POST', '/api/auth/account/username', ['username' => ' Countess '])['username']);

        $this->client->request('POST', '/api/auth/logout');
        $this->json('POST', '/api/auth/login', ['login' => 'ada', 'password' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(401);
        $this->json('POST', '/api/auth/login', ['login' => 'Countess', 'password' => self::PASSWORD]);
        self::assertResponseIsSuccessful();
        $this->json('GET', '/api/auth/me');
        self::assertSame(self::EMAIL, $this->answer()['email']);
        $this->json('POST', '/api/auth/token', ['login' => 'countess', 'password' => self::PASSWORD]);
        self::assertResponseIsSuccessful();
    }

    public function testTheAvatarTakesOnlyAKnownHue(): void
    {
        $this->client->loginUser($this->user);

        $this->json('POST', '/api/auth/account/avatar', ['hue' => 'chartreuse']);
        self::assertResponseStatusCodeSame(422);
        $this->json('POST', '/api/auth/account/avatar', ['hue' => '#12345']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('teal', $this->json('POST', '/api/auth/account/avatar', ['hue' => 'teal'])['hue']);
        self::assertSame('#3a7bd5', $this->json('POST', '/api/auth/account/avatar', ['hue' => '#3a7bd5'])['hue']);
        self::assertNull($this->json('POST', '/api/auth/account/avatar', ['hue' => null])['hue']);
    }

    /**
     * @return array<string, mixed>
     */
    public function testDeletingTheAccountWaitsAMonthAndALoginCancelsIt(): void
    {
        $this->json('POST', '/api/auth/login', ['login' => self::EMAIL, 'password' => self::PASSWORD]);

        $this->json('POST', '/api/auth/account/delete', ['confirmation' => 'ADA', 'password' => self::PASSWORD]);
        self::assertSame(['error' => 'confirmation'], $this->answer());
        $this->json('POST', '/api/auth/account/delete', ['confirmation' => 'ada', 'password' => 'wrong']);
        self::assertSame(['error' => 'invalid_password'], $this->answer());
        $due = $this->json('POST', '/api/auth/account/delete', ['confirmation' => 'ada', 'password' => self::PASSWORD]);
        self::assertResponseIsSuccessful();
        self::assertIsString($due['dueAt'] ?? null);
        self::assertSame((new \DateTimeImmutable('+30 days'))->format('Y-m-d'), substr($due['dueAt'], 0, 10));
        self::assertEmailCount(1);
        $mail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $mail);
        self::assertSame(self::subject(AccountMail::DELETION_SCHEDULED), $mail->getSubject());

        $this->json('GET', '/api/auth/me');
        self::assertResponseStatusCodeSame(401);
        $this->json('POST', '/api/auth/login', ['login' => 'ada', 'password' => self::PASSWORD]);
        self::assertSame(['error' => 'account_deleting'], $this->answer());
        $this->json('POST', '/api/auth/login', ['login' => 'ada', 'password' => self::PASSWORD, 'resume' => true]);
        self::assertResponseIsSuccessful();

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => self::EMAIL]);
        self::assertInstanceOf(User::class, $user);
        self::assertFalse($user->isPaused());
        self::assertNull($entityManager->find(AccountDeletion::class, $user));
    }

    public function testAPausedAccountComesBackOnlyWhenItsLoginAsks(): void
    {
        $this->json('POST', '/api/auth/login', ['login' => self::EMAIL, 'password' => self::PASSWORD]);
        $this->json('POST', '/api/auth/account/pause', ['password' => 'wrong']);
        self::assertSame(['error' => 'invalid_password'], $this->answer());
        $this->json('POST', '/api/auth/account/pause', ['password' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(204);
        $this->json('GET', '/api/auth/me');
        self::assertResponseStatusCodeSame(401);

        $this->json('POST', '/api/auth/login', ['login' => 'ada', 'password' => 'wrong']);
        self::assertSame(['error' => 'invalid_credentials'], $this->answer(), 'A wrong password says nothing of the pause.');
        $this->json('POST', '/api/auth/login', ['login' => 'ada', 'password' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(403);
        self::assertSame(['error' => 'account_paused'], $this->answer());
        $this->json('POST', '/api/auth/login', ['login' => 'ada', 'password' => self::PASSWORD, 'resume' => true]);
        self::assertResponseIsSuccessful();
        $this->json('GET', '/api/auth/me');
        self::assertResponseIsSuccessful();
    }

    public function testTheLastAdminCannotDeleteTheirAccount(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->user->setRoles(['ROLE_ADMIN']);
        $entityManager->flush();
        $this->client->loginUser($this->user);

        $this->json('POST', '/api/auth/account/delete', ['confirmation' => 'ada', 'password' => self::PASSWORD]);

        self::assertResponseStatusCodeSame(409);
        self::assertSame(['error' => 'last_admin'], $this->answer());
    }

    private function json(string $method, string $uri, array $body = []): array
    {
        $this->client->request($method, $uri, server: ['CONTENT_TYPE' => 'application/json'], content: json_encode($body, \JSON_THROW_ON_ERROR));

        return $this->answer();
    }

    /**
     * @return array<string, mixed>
     */
    private function answer(): array
    {
        $answer = json_decode((string) $this->client->getResponse()->getContent(), true);

        return \is_array($answer) ? $answer : [];
    }

    /**
     * @return array{url: string, body: array{current: string, email: string, expires: int, hash: string}}
     */
    private function linkOf(Email $email): array
    {
        self::assertSame(1, preg_match('#https?://\S+#', (string) $email->getTextBody(), $match));
        parse_str((string) parse_url($match[0], \PHP_URL_QUERY), $query);
        foreach (['current', 'email', '_expiration', '_hash'] as $name) {
            self::assertIsString($query[$name] ?? null);
        }

        return ['url' => $match[0], 'body' => ['current' => $query['current'], 'email' => $query['email'], 'expires' => (int) $query['_expiration'], 'hash' => $query['_hash']]];
    }
}
