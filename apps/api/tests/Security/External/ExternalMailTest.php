<?php

declare(strict_types=1);

namespace App\Tests\Security\External;

use App\Security\External\ExternalIdentity;
use App\Security\External\ExternalLogins;
use App\Security\TwoFactor\TwoFactorCodes;
use Doctrine\ORM\EntityManagerInterface;
use OTPHP\TOTP;
use Psr\Clock\ClockInterface;

// The owner of an account links an external login without its password, by a mailed link.
final class ExternalMailTest extends ExternalTestCase
{
    private const string SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    public function testTheMailedLinkLinksOnlyOnceConfirmed(): void
    {
        $token = $this->askLink();
        $this->client->getCookieJar()->clear();

        self::assertSame(['username' => 'ada', 'provider' => 'Fake'], $this->json('POST', '/api/auth/external/mail/check', ['token' => $token]));
        self::assertSame(0, $this->logins(), 'Opening the page links nothing.');
        $this->json('POST', '/api/auth/external/mail/confirm', ['token' => $token]);
        self::assertResponseStatusCodeSame(204);
        self::assertSame(1, $this->logins());
        $this->json('GET', '/api/auth/me');
        self::assertResponseStatusCodeSame(401, 'The link signs no one in.');
        self::assertNotSame('', $this->account()->getPassword(), 'A confirmed account keeps its password.');

        self::assertSame(['error' => 'invalid_link'], $this->json('POST', '/api/auth/external/mail/confirm', ['token' => $token]));
        self::assertSame('ada', $this->enter('sub-1')['username'] ?? null);
    }

    public function testAnAccountNeverConfirmedLosesEveryWayInOfSomeoneElse(): void
    {
        self::getContainer()->get(EntityManagerInterface::class)->getConnection()->executeStatement('UPDATE app_user SET email_verified_at = NULL');
        self::getContainer()->get(ExternalLogins::class)->add($this->account(), new ExternalIdentity('other', 'thief', null, 'Mallory'));

        $this->json('POST', '/api/auth/external/mail/confirm', ['token' => $this->askLink()]);

        self::assertResponseStatusCodeSame(204);
        self::assertSame(['error' => 'invalid_credentials'], $this->json('POST', '/api/auth/login', ['login' => self::EMAIL, 'password' => self::PASSWORD]));
        self::assertSame(1, $this->logins(), 'Only the one the owner just linked.');
        self::assertFalse($this->enter('sub-1')['hasPassword'] ?? null);
    }

    public function testTwoFactorAsksItsCode(): void
    {
        self::getContainer()->get(TwoFactorCodes::class)->enable($this->account(), self::SECRET);
        $token = $this->askLink();
        $confirm = fn (string $code): array => $this->json('POST', '/api/auth/external/mail/confirm', ['token' => $token, 'code' => $code]);

        self::assertSame(['error' => 'code_required'], $confirm(''));
        self::assertSame(['error' => 'invalid_code'], $confirm('000000'));
        self::assertSame(0, $this->logins());
        self::assertSame([], $confirm(TOTP::createFromSecret(self::SECRET, self::getContainer()->get(ClockInterface::class))->now()));
        self::assertSame(1, $this->logins());
    }

    public function testANewPasswordKillsTheLink(): void
    {
        $token = $this->askLink();
        self::getContainer()->get(EntityManagerInterface::class)->getConnection()->executeStatement("UPDATE app_user SET password = 'other'");
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        self::assertSame(['error' => 'invalid_link'], $this->json('POST', '/api/auth/external/mail/check', ['token' => $token]));
        self::assertResponseStatusCodeSame(400);
    }

    public function testOnlyTheBrowserBackFromTheProviderAsksTheMail(): void
    {
        $ticket = $this->travel('sub-1')['code'];
        $this->client->getCookieJar()->clear();

        self::assertSame(['error' => 'expired'], $this->json('POST', '/api/auth/external/mail', ['ticket' => $ticket]));
        self::assertEmailCount(0);
    }

    private function askLink(): string
    {
        $this->json('POST', '/api/auth/external/mail', ['ticket' => $this->travel('sub-1')['code'], 'language' => 'fr']);
        self::assertResponseStatusCodeSame(204);
        self::assertSame(1, preg_match('#https?://\S+/fr/link-login\S+#', $this->mail('Relier Fake à votre compte'), $match));

        return self::query($match[0])['token'];
    }
}
