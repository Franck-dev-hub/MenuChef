<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\User;
use App\Mail\AccountMail;
use App\Security\AccountLanguage;
use App\Security\EmailVerificationLinks;
use App\Security\MailDelivery;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Twig\Environment;

final class RegisterTest extends WebTestCase
{
    private const string PASSWORD = 'a long passphrase of words';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::getContainer()->get(EntityManagerInterface::class)->createQuery('DELETE FROM '.User::class)->execute();
    }

    public function testSignUpMailsALinkAndSignsNoOneIn(): void
    {
        $this->register(['username' => 'Ada', 'email' => 'Ada@Example.com', 'password' => self::PASSWORD, 'language' => 'fr']);

        self::assertResponseStatusCodeSame(204);
        self::assertSame('', $this->client->getResponse()->getContent());
        self::assertEmailCount(1);
        $mail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $mail);
        self::assertSame('ada@example.com', $mail->getTo()[0]->getAddress());
        self::assertStringContainsString('Compte : ada@example.com', (string) $mail->getTextBody());
        self::assertStringContainsString('/fr/verify-email?', (string) $mail->getTextBody());
        $this->client->request('GET', '/api/auth/me');
        self::assertResponseStatusCodeSame(401);
    }

    public function testWithoutAMailerTheSignUpIsRefused(): void
    {
        self::getContainer()->set(MailDelivery::class, new MailDelivery('null://null'));

        $this->register(['username' => 'ada', 'email' => 'ada@example.com', 'password' => self::PASSWORD]);

        self::assertResponseStatusCodeSame(503);
        self::assertSame(['error' => 'mail_off'], $this->json());
        self::assertSame(0, $this->accounts());
    }

    public function testAMailThatFailsLeavesNoAccount(): void
    {
        $mailer = self::createStub(MailerInterface::class);
        $mailer->method('send')->willThrowException(new TransportException('Connection refused'));
        self::getContainer()->set(EmailVerificationLinks::class, new EmailVerificationLinks(self::getContainer()->get(UriSigner::class), new AccountMail($mailer, self::getContainer()->get(Environment::class), 'no-reply@example.com', 'https://example.com', 'dev', ''), new AccountLanguage([]), 'https://example.com'));

        $this->register(['username' => 'ada', 'email' => 'ada@example.com', 'password' => self::PASSWORD]);

        self::assertResponseStatusCodeSame(503);
        self::assertSame(['error' => 'mail_failed'], $this->json());
        self::assertSame(0, $this->accounts());
    }

    public function testATakenEmailOrUsernameIsSaid(): void
    {
        $this->register(['username' => 'ada', 'email' => 'ada@example.com', 'password' => self::PASSWORD]);

        $this->register(['username' => 'ADA', 'email' => 'ada@example.com', 'password' => self::PASSWORD]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['errors' => ['username' => 'taken', 'email' => 'taken']], $this->json());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function weakPasswords(): iterable
    {
        yield 'under 12 characters' => ['elevenchars', 'too_short'];
        yield 'digits alone under 16' => ['123456789012345', 'digits_only'];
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

    public function testSixteenDigitsPass(): void
    {
        $this->register(['username' => 'ada', 'email' => 'ada@example.com', 'password' => '4929173305816642']);

        self::assertResponseStatusCodeSame(204);
    }

    public function testRefusesAQuotedEmail(): void
    {
        $this->register(['username' => 'ada', 'email' => '"a;=1+1;b"@example.com', 'password' => self::PASSWORD]);

        self::assertSame(['errors' => ['email' => 'invalid']], $this->json());
    }

    private function accounts(): int
    {
        $count = self::getContainer()->get(Connection::class)->fetchOne('SELECT COUNT(*) FROM app_user');

        return is_numeric($count) ? (int) $count : -1;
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
