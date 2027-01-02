<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\SecurityEvent;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\MailDelivery;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Mime\Email;

final class EmailVerificationTest extends AccountTestCase
{
    private const array CREDENTIALS = ['login' => self::EMAIL, 'password' => self::PASSWORD];

    protected function setUp(): void
    {
        parent::setUp();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM '.SecurityEvent::class)->execute();
        $entityManager->getConnection()->executeStatement('UPDATE app_user SET email_verified_at = NULL');
        $entityManager->clear();
    }

    #[DataProvider('logins')]
    public function testAnUnverifiedAccountIsToldOnlyAfterTheRightPassword(string $uri): void
    {
        self::assertSame(['error' => 'invalid_credentials'], $this->json('POST', $uri, ['login' => self::EMAIL, 'password' => 'wrong']));
        self::assertResponseStatusCodeSame(401);

        self::assertSame(['error' => 'email_unverified'], $this->json('POST', $uri, self::CREDENTIALS));
        self::assertResponseStatusCodeSame(403);
        $this->json('GET', '/api/auth/me');
        self::assertResponseStatusCodeSame(401);
        self::assertSame(1, self::getContainer()->get(EntityManagerInterface::class)->getRepository(SecurityEvent::class)->count(), 'Only the wrong password is a failure.');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function logins(): iterable
    {
        yield 'site' => ['/api/auth/login'];
        yield 'app' => ['/api/auth/token'];
    }

    public function testTheLinkShowsTheUsernameThenOpensTheAccount(): void
    {
        $link = $this->askLink();

        self::assertSame(['username' => 'ada', 'verified' => false], $this->json('POST', '/api/auth/email/verify/check', $link));
        $this->json('POST', '/api/auth/login', self::CREDENTIALS);
        self::assertResponseStatusCodeSame(403, 'Opening the page confirms nothing.');

        $this->json('POST', '/api/auth/email/verify', $link);
        self::assertResponseStatusCodeSame(204);
        $this->json('GET', '/api/auth/me');
        self::assertResponseStatusCodeSame(401, 'The link signs no one in.');
        $this->json('POST', '/api/auth/email/verify', $link);
        self::assertResponseStatusCodeSame(204, 'A second click is no error.');
        $this->json('POST', '/api/auth/login', self::CREDENTIALS);
        self::assertResponseIsSuccessful();
    }

    public function testAnExpiredOrForgedLinkIsRefused(): void
    {
        $signed = self::getContainer()->get(UriSigner::class)->sign('http://localhost/verify-email?email='.urlencode(self::EMAIL), time() - 1, $this->user->getPassword().$this->user->getSessionStamp());
        parse_str((string) parse_url($signed, \PHP_URL_QUERY), $query);
        $link = $this->askLink();

        foreach ([
            ['expires' => (int) $query['_expiration'], 'hash' => $query['_hash']] + $link,
            ['expires' => $link['expires'] + 60] + $link,
            ['hash' => 'forged'] + $link,
            ['email' => 'nobody@example.com'] + $link,
        ] as $broken) {
            foreach (['/api/auth/email/verify/check', '/api/auth/email/verify'] as $uri) {
                self::assertSame(['error' => 'invalid_link'], $this->json('POST', $uri, $broken));
                self::assertResponseStatusCodeSame(400);
            }
        }
        self::assertFalse(self::getContainer()->get(UserRepository::class)->findOneByEmail(self::EMAIL)?->isEmailVerified());
    }

    public function testANewPasswordKillsTheLink(): void
    {
        $link = $this->askLink();
        self::getContainer()->get(EntityManagerInterface::class)->createQuery('UPDATE '.User::class." u SET u.password = 'other'")->execute();

        $this->json('POST', '/api/auth/email/verify', $link);

        self::assertResponseStatusCodeSame(400);
    }

    #[DataProvider('resends')]
    public function testTheResendAnswersTheSameWhateverTheAccount(string $login, int $mails): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $grace = new User('grace@example.com', 'grace');
        $grace->verifyEmail();
        $entityManager->persist($grace);
        $entityManager->flush();

        self::assertSame([], $this->json('POST', '/api/auth/email/resend', ['login' => $login]));

        self::assertResponseStatusCodeSame(204);
        self::assertEmailCount($mails);
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function resends(): iterable
    {
        yield 'its email' => [self::EMAIL, 1];
        yield 'its username' => ['ada', 1];
        yield 'a verified account' => ['grace@example.com', 0];
        yield 'an unknown email' => ['nobody@example.com', 0];
        yield 'an unknown username' => ['nobody', 0];
    }

    public function testTheResendSaysWhenNoMailCanLeave(): void
    {
        self::getContainer()->set(MailDelivery::class, new MailDelivery('null://null'));

        self::assertSame(['error' => 'mail_off'], $this->json('POST', '/api/auth/email/resend', ['login' => 'nobody']));
        self::assertResponseStatusCodeSame(503);
    }

    /**
     * @return array{email: string, expires: int, hash: string}
     */
    private function askLink(): array
    {
        $this->json('POST', '/api/auth/email/resend', ['login' => self::EMAIL]);
        $mail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $mail);
        self::assertSame(1, preg_match('#https?://\S+#', (string) $mail->getTextBody(), $match));
        parse_str((string) parse_url($match[0], \PHP_URL_QUERY), $query);
        foreach (['email', '_expiration', '_hash'] as $name) {
            self::assertIsString($query[$name] ?? null);
        }

        return ['email' => $query['email'], 'expires' => (int) $query['_expiration'], 'hash' => $query['_hash']];
    }
}
