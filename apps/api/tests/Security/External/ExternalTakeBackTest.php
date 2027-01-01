<?php

declare(strict_types=1);

namespace App\Tests\Security\External;

use App\Mail\AccountMail;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

// Someone else got into the account first: the reset of its owner must leave them no way in.
final class ExternalTakeBackTest extends ExternalTestCase
{
    public function testAPasswordResetRemovesTheLoginLinkedWithTheStolenPassword(): void
    {
        $this->enter('thief', ['password' => self::PASSWORD]);
        self::assertSame(1, $this->logins());
        $this->client->getCookieJar()->clear();

        $this->reset();

        self::assertSame(0, $this->logins());
        self::assertContains(self::subject(AccountMail::EXTERNAL_LOGIN_REMOVED), array_map(static fn (RawMessage $mail): ?string => $mail instanceof Email ? $mail->getSubject() : null, self::getMailerMessages()));
        self::assertSame('link_needed', $this->enter('thief')['error'] ?? null);
    }

    private function reset(): void
    {
        $this->json('POST', '/api/auth/password/forgot', ['email' => self::EMAIL]);
        self::assertSame(1, preg_match('#https?://\S+/reset-password\S+#', $this->texts(), $match));
        $link = self::query($match[0]);
        $this->json('POST', '/api/auth/password/reset', ['expires' => (int) $link['expires'], 'password' => self::NEW_PASSWORD] + $link);
        self::assertResponseStatusCodeSame(204);
    }

    // Every mail of the last request.
    private function texts(): string
    {
        return implode("\n", array_map(static fn (RawMessage $mail): string => $mail instanceof Email ? (string) $mail->getTextBody() : '', self::getMailerMessages()));
    }
}
