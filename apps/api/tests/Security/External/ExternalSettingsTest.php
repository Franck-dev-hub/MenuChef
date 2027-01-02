<?php

declare(strict_types=1);

namespace App\Tests\Security\External;

use App\Entity\User;
use App\Mail\AccountMail;
use App\Security\MailDelivery;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;

final class ExternalSettingsTest extends ExternalTestCase
{
    private const string LINK = '/api/auth/external/fake/link';
    private const string REMOVE = '/api/auth/external/fake/remove';

    public function testLinkingAsksThePasswordThenListsTheAccount(): void
    {
        $this->signIn();
        self::assertSame([['provider' => 'fake', 'label' => 'Fake', 'account' => null]], $this->json('GET', '/api/auth/external/accounts'));
        self::assertSame(['error' => 'invalid_password'], $this->json('POST', self::LINK));

        // Another address than the account's: the owner is signed in, it proves nothing here.
        $this->provider->email = 'ada.home@example.com';
        $ticket = $this->travel('sub-1', ['password' => self::PASSWORD], self::LINK)['code'];
        self::assertSame(0, $this->logins(), 'Coming back links nothing by itself.');
        $this->json('POST', '/api/auth/external/link', ['ticket' => $ticket]);

        self::assertResponseStatusCodeSame(204);
        self::assertStringContainsString('Fake', $this->mail(self::subject(AccountMail::EXTERNAL_LOGIN_ADDED)));
        self::assertSame([['provider' => 'fake', 'label' => 'Fake', 'account' => 'ada.home@example.com']], $this->json('GET', '/api/auth/external/accounts'));
        $export = $this->json('POST', '/api/auth/account/export', ['password' => self::PASSWORD]);
        self::assertIsArray($export['externalLogins']);
        self::assertSame(['fake', 'sub-1'], [$export['externalLogins'][0]['provider'], $export['externalLogins'][0]['subject']]);
    }

    public function testALinkGoesOnlyToTheAccountThatAskedIt(): void
    {
        $this->signIn();
        $ticket = $this->travel('sub-1', ['password' => self::PASSWORD], self::LINK)['code'];
        self::assertSame(['error' => 'expired'], $this->json('POST', '/api/auth/external/login', ['ticket' => $ticket]), 'It logs no one in.');
        $this->json('POST', '/api/auth/logout');
        $this->provider->email = 'grace@example.com';
        $this->enter('sub-2');

        self::assertSame(['error' => 'expired'], $this->json('POST', '/api/auth/external/link', ['ticket' => $ticket]));
        self::assertSame(1, $this->logins());
    }

    public function testAnOutsideAccountOpensOneAccountOnly(): void
    {
        $this->provider->email = 'grace@example.com';
        $this->enter('sub-1');
        $this->json('POST', '/api/auth/logout');
        $this->signIn();

        $ticket = $this->travel('sub-1', ['password' => self::PASSWORD], self::LINK)['code'];

        self::assertSame(['error' => 'taken'], $this->json('POST', '/api/auth/external/link', ['ticket' => $ticket]));
    }

    public function testRemovingAsksThePasswordAndKeepsThisSession(): void
    {
        $this->enter('sub-1', ['password' => self::PASSWORD]);
        $stamp = $this->account()->getSessionStamp();
        self::assertSame(['error' => 'invalid_password'], $this->json('POST', self::REMOVE));

        $this->json('POST', self::REMOVE, ['password' => self::PASSWORD]);

        self::assertResponseStatusCodeSame(204);
        self::assertStringContainsString('Fake', $this->mail(self::subject(AccountMail::EXTERNAL_LOGIN_REMOVED)));
        self::assertSame(0, $this->logins());
        self::assertNotSame($stamp, $this->account()->getSessionStamp(), 'The other sessions end.');
        $this->json('GET', '/api/auth/me');
        self::assertResponseIsSuccessful();
    }

    public function testTheLastWayInStaysUntilAPasswordExists(): void
    {
        $this->openWithoutPassword();
        self::assertSame(['error' => 'last_login'], $this->json('POST', self::REMOVE, ['mailCode' => $this->askCode()]));
        self::assertSame(1, $this->logins());

        // The reset link is what creates the first password.
        $this->json('POST', '/api/auth/password/forgot', ['email' => 'grace@example.com']);
        self::assertSame(1, preg_match('#https?://\S+#', $this->mail('Choose a new password'), $match));
        $link = self::query($match[0]);
        $this->json('POST', '/api/auth/password/reset', ['email' => $link['email'], 'expires' => (int) $link['expires'], 'hash' => $link['hash'], 'password' => self::NEW_PASSWORD]);
        self::assertResponseStatusCodeSame(204);
        $this->json('GET', '/api/auth/me');
        self::assertResponseStatusCodeSame(401, 'A new password ends the session that asked for it too.');
        $this->json('POST', '/api/auth/login', ['login' => 'grace@example.com', 'password' => self::NEW_PASSWORD]);

        $this->json('POST', self::REMOVE, ['password' => self::NEW_PASSWORD]);
        self::assertResponseStatusCodeSame(204);
    }

    /**
     * @param array<string, string> $body
     */
    #[DataProvider('changes')]
    public function testAMailedCodeStandsForTheMissingPassword(string $uri, array $body): void
    {
        $this->openWithoutPassword();
        foreach ([[], ['password' => ''], ['mailCode' => '000000']] as $proof) {
            self::assertSame(['error' => 'invalid_mail_code'], $this->json('POST', $uri, $proof + $body));
        }

        $code = $this->askCode();
        $this->json('POST', $uri, ['mailCode' => $code] + $body);

        self::assertResponseIsSuccessful();
        if (!str_contains($uri, 'account/pause') && !str_contains($uri, 'account/delete')) {
            self::assertSame(['error' => 'invalid_mail_code'], $this->json('POST', '/api/auth/account/export', ['mailCode' => $code]), 'A code serves once.');
        }
    }

    /**
     * @return iterable<string, array{string, array<string, string>}>
     */
    public static function changes(): iterable
    {
        yield 'export' => ['/api/auth/account/export', []];
        yield 'email' => ['/api/auth/account/email', ['email' => 'new@example.com']];
        yield 'pause' => ['/api/auth/account/pause', []];
        yield 'deletion' => ['/api/auth/account/delete', ['confirmation' => 'grace']];
        yield '2FA' => ['/api/auth/two-factor/start', []];
    }

    public function testAnAccountWithAPasswordGetsNoMailedCode(): void
    {
        $this->signIn();

        self::assertSame(['error' => 'has_password'], $this->json('POST', '/api/auth/account/code'));
        self::assertEmailCount(0);
    }

    public function testTheCodeSaysWhenNoMailCanLeave(): void
    {
        $this->user->setPassword('');
        self::getContainer()->get(EntityManagerInterface::class)->flush();
        $this->client->loginUser($this->user);
        self::getContainer()->set(MailDelivery::class, new MailDelivery('null://null'));

        self::assertSame(['error' => 'mail_off'], $this->json('POST', '/api/auth/account/code'));
    }

    #[DataProvider('passwords')]
    public function testNoPasswordOpensAnAccountWithoutOne(string $password): void
    {
        $this->openWithoutPassword();
        $this->json('POST', '/api/auth/logout');

        foreach (['/api/auth/login', '/api/auth/token'] as $uri) {
            $this->json('POST', $uri, ['login' => 'grace@example.com', 'password' => $password]);
            self::assertGreaterThanOrEqual(400, $this->client->getResponse()->getStatusCode());
        }
        $this->json('GET', '/api/auth/me');
        self::assertResponseStatusCodeSame(401);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function passwords(): iterable
    {
        yield 'empty' => [''];
        yield 'a space' => [' '];
        yield 'any' => [self::PASSWORD];
    }

    private function openWithoutPassword(): void
    {
        $this->provider->email = 'grace@example.com';
        $this->enter('sub-1');
        self::assertResponseIsSuccessful();
        self::assertInstanceOf(User::class, $this->account('grace@example.com'));
    }

    private function askCode(): string
    {
        $this->json('POST', '/api/auth/account/code', ['language' => 'en-GB']);
        self::assertResponseStatusCodeSame(204);
        self::assertSame(1, preg_match('/^\d{6}$/m', $this->mail('Your code'), $match));

        return $match[0];
    }
}
