<?php

declare(strict_types=1);

namespace App\Tests\Security\External;

use App\Mail\AccountMail;
use App\Security\MailDelivery;
use App\Security\TwoFactor\TwoFactorCodes;
use Doctrine\ORM\EntityManagerInterface;
use OTPHP\TOTP;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Clock\ClockInterface;

final class ExternalLoginTest extends ExternalTestCase
{
    private const string SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    public function testSomeoneNewGetsAVerifiedAccountWithoutAPassword(): void
    {
        $this->provider->email = 'Franck.S+site@Example.com';

        $answer = $this->enter('sub-1');

        self::assertResponseIsSuccessful();
        self::assertSame(['franck.s+site@example.com', 'franck.s', false], [$answer['email'], $answer['username'], $answer['hasPassword']]);
        self::assertTrue($this->account('franck.s+site@example.com')->isEmailVerified());
        $this->json('GET', '/api/auth/me');
        self::assertResponseIsSuccessful();
    }

    public function testSomeoneNewKeepsTheLanguageOfThePage(): void
    {
        [$page] = self::twoLanguages();
        $this->provider->email = 'grace@example.com';

        self::assertSame($page, $this->enter('sub-1', ['language' => $page])['language'] ?? null);
    }

    public function testTheSubjectRecognisesTheAccountWhateverTheAddress(): void
    {
        $this->provider->email = 'grace@example.com';
        $this->enter('sub-1');
        $this->json('POST', '/api/auth/logout');

        foreach (['moved@example.com', self::EMAIL, null] as $email) {
            $this->provider->email = $email;
            self::assertSame('grace', $this->enter('sub-1')['username'] ?? null);
            $this->json('POST', '/api/auth/logout');
        }
        self::assertSame(1, $this->logins());
    }

    public function testAnAddressTheProviderDoesNotVouchForOpensNothing(): void
    {
        $this->provider->email = null;

        self::assertSame(['error' => 'no_verified_email'], $this->enter('sub-1'));
        self::assertResponseStatusCodeSame(409);
        self::assertSame(0, $this->logins());
    }

    public function testNoAccountIsMadeWhenNoMailCanLeave(): void
    {
        $this->provider->email = 'grace@example.com';
        self::getContainer()->set(MailDelivery::class, new MailDelivery('null://null'));

        self::assertSame(['error' => 'mail_off'], $this->enter('sub-1'));
        self::assertResponseStatusCodeSame(503);
    }

    public function testAnAccountWithThisAddressIsLinkedOnlyAfterItsPassword(): void
    {
        $ticket = $this->travel('sub-1')['code'];

        self::assertSame(['error' => 'link_needed', 'email' => self::EMAIL], $this->json('POST', '/api/auth/external/login', ['ticket' => $ticket]));
        self::assertSame(['error' => 'invalid_credentials'], $this->json('POST', '/api/auth/external/login', ['ticket' => $ticket, 'password' => 'wrong']));
        self::assertSame(0, $this->logins());
        $this->json('GET', '/api/auth/me');
        self::assertResponseStatusCodeSame(401);

        self::assertSame('ada', $this->json('POST', '/api/auth/external/login', ['ticket' => $ticket, 'password' => self::PASSWORD])['username'] ?? null);
        self::assertStringContainsString('Fake', $this->mail(self::subject(AccountMail::EXTERNAL_LOGIN_ADDED)));
        self::assertSame(1, $this->logins());

        self::assertSame(['error' => 'already_linked'], $this->enter('sub-2'), 'One login per provider.');
        self::assertSame('ada', $this->enter('sub-1')['username'] ?? null);
    }

    public function testThePasswordAndTheProviderVerifyAnAddressNeverConfirmed(): void
    {
        self::getContainer()->get(EntityManagerInterface::class)->getConnection()->executeStatement('UPDATE app_user SET email_verified_at = NULL');

        $this->enter('sub-1', ['password' => self::PASSWORD]);

        self::assertResponseIsSuccessful();
        self::assertTrue($this->account()->isEmailVerified());
    }

    public function testTwoFactorAsksItsCodeAfterTheProvider(): void
    {
        $this->enter('sub-1', ['password' => self::PASSWORD]);
        $this->json('POST', '/api/auth/logout');
        self::getContainer()->get(TwoFactorCodes::class)->enable($this->account(), self::SECRET);
        $ticket = $this->travel('sub-1')['code'];
        $login = fn (string $code): array => $this->json('POST', '/api/auth/external/login', ['ticket' => $ticket, 'code' => $code]);

        self::assertSame(['error' => 'code_required'], $login(''));
        self::assertSame(['error' => 'invalid_code'], $login('000000'));
        self::assertSame('ada', $login(TOTP::createFromSecret(self::SECRET, self::getContainer()->get(ClockInterface::class))->now())['username'] ?? null);
        self::assertSame(['error' => 'expired'], $login(''), 'The code of the address served once.');
    }

    public function testASuspendedOrPausedAccountStaysClosed(): void
    {
        $this->enter('sub-1', ['password' => self::PASSWORD]);
        $this->json('POST', '/api/auth/logout');
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $user = $this->account();
        $user->suspend();
        $entityManager->flush();
        self::assertSame(['error' => 'account_suspended'], $this->enter('sub-1'));

        $user = $this->account();
        $user->reactivate();
        $user->pause();
        $entityManager->flush();
        $ticket = $this->travel('sub-1')['code'];
        self::assertSame(['error' => 'account_paused'], $this->json('POST', '/api/auth/external/login', ['ticket' => $ticket]));
        $this->json('POST', '/api/auth/external/login', ['ticket' => $ticket, 'resume' => true]);
        self::assertResponseIsSuccessful();
    }

    public function testTheTriesOfTheAccountAreLimited(): void
    {
        $this->keepTheCounts();
        $ticket = $this->travel('sub-1')['code'];
        for ($try = 0; $try < 5; ++$try) {
            $this->json('POST', '/api/auth/external/login', ['ticket' => $ticket, 'password' => 'wrong']);
            self::assertResponseStatusCodeSame(401);
        }

        $this->json('POST', '/api/auth/external/login', ['ticket' => $ticket, 'password' => self::PASSWORD]);

        self::assertResponseStatusCodeSame(429);
    }

    public function testRememberMeFollowsTheTrip(): void
    {
        $this->provider->email = 'grace@example.com';
        $this->json('POST', '/api/auth/external/login', ['ticket' => $this->travel('sub-1', ['remember' => true])['code']]);
        self::assertNotNull($this->client->getCookieJar()->get('REMEMBERME'));
        $this->json('POST', '/api/auth/logout');

        $this->enter('sub-1');
        self::assertNull($this->client->getCookieJar()->get('REMEMBERME'));
    }

    public function testAnotherBrowserCanUseNeitherTheStateNorTheCode(): void
    {
        $answer = $this->json('POST', '/api/auth/external/fake/start');
        self::assertIsString($answer['url']);
        $cookie = $this->client->getCookieJar()->get('external_login', '/api/auth/external/') ?? self::fail('No cookie.');
        self::assertTrue($cookie->isHttpOnly());
        $this->client->getCookieJar()->clear();
        self::assertSame(['error' => 'expired'], $this->comeBack('sub-1', $answer['url']));

        $this->client->getCookieJar()->set($cookie);
        $ticket = $this->comeBack('sub-1', $answer['url'])['code'];
        self::assertSame(['error' => 'expired'], $this->comeBack('sub-1', $answer['url']), 'A state serves once.');
        $this->client->getCookieJar()->clear();
        self::assertSame(['error' => 'expired'], $this->json('POST', '/api/auth/external/login', ['ticket' => $ticket]));
    }

    public function testARefusalAtTheProviderComesBackToTheSite(): void
    {
        $answer = $this->json('POST', '/api/auth/external/fake/start', ['language' => 'fr']);
        self::assertIsString($answer['url']);

        $this->client->request('GET', '/api/auth/external/fake/callback?error=access_denied&state='.self::query($answer['url'])['state']);

        self::assertResponseRedirects('/fr/external-login?error=cancelled');
        self::assertSame(['error' => 'provider'], $this->travel(''));
    }

    public function testAWriteFromAnotherSiteStartsNothing(): void
    {
        $this->json('POST', '/api/auth/external/fake/start', [], ['HTTP_SEC_FETCH_SITE' => 'cross-site']);

        self::assertResponseStatusCodeSame(403);
    }

    public function testAnUnknownProviderIsRefused(): void
    {
        self::assertSame(['fake'], $this->json('GET', '/api/auth/external'));
        self::assertSame(['error' => 'unknown_provider'], $this->json('POST', '/api/auth/external/other/start'));
        self::assertResponseStatusCodeSame(404);
    }

    #[DataProvider('addresses')]
    public function testTheUsernameComesFromTheAddress(string $email, string $username): void
    {
        $this->provider->email = $email;

        self::assertSame($username, $this->enter('sub-1')['username'] ?? null);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function addresses(): iterable
    {
        yield 'a tag' => ['franck.s+news@example.com', 'franck.s'];
        yield 'capitals' => ['Grace.Hopper@example.com', 'grace.hopper'];
        yield 'characters not allowed' => ["o'brien&co@example.com", 'obrienco'];
        yield 'too short' => ['jo@example.com', 'user-jo'];
        yield 'nothing left' => ['&@example.com', 'user'];
        yield 'too long' => [str_repeat('a', 40).'@example.com', str_repeat('a', 30)];
        yield 'taken' => ['ada@other.example', 'ada2'];
    }
}
