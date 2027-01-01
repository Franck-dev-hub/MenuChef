<?php

declare(strict_types=1);

namespace App\Tests\Mail;

use App\Mail\AccountMail;
use App\Mail\Text\English;
use App\Mail\Text\French;
use App\Mail\Text\Italian;
use App\Mail\Text\Spanish;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Twig\Environment;

final class AccountMailTest extends KernelTestCase
{
    private const string LINK = 'https://example.com/fr/verify-email?email=ada%40example.com&_hash=abc';
    private const array ACTIONS = [AccountMail::VERIFY_EMAIL, AccountMail::RESET_PASSWORD, AccountMail::EMAIL_CHANGE, AccountMail::EXTERNAL_LINK];
    private const array VALUES = ['{provider}' => 'Fake', '{device}' => 'Firefox, Linux', '{email}' => 'new@example.com', '{code}' => '482913'];

    /**
     * @return iterable<string, array{string, string, array<string, mixed>}>
     */
    public static function mails(): iterable
    {
        foreach (['fr' => French::MAILS, 'en-GB' => English::MAILS, 'es' => Spanish::MAILS, 'it' => Italian::MAILS] as $language => $mails) {
            foreach ($mails as $type => $text) {
                yield $type.' in '.$language => [$type, $language, $text];
            }
        }
    }

    /**
     * @param array<string, mixed> $text
     */
    #[DataProvider('mails')]
    public function testEachMailShowsItsTextsButtonOrCodeAndLinkInBothVersions(string $type, string $language, array $text): void
    {
        $link = \in_array($type, self::ACTIONS, true) ? self::LINK : null;
        $mail = $this->mail('prod')->build($type, $language, 'ada@example.com', self::VALUES + ['{deleted_on}' => new \DateTimeImmutable('2027-01-29')], $link);
        [$html, $plain] = self::bodies($mail);
        $fill = static fn (mixed $value): string => strtr(\is_string($value) ? $value : '', self::VALUES);

        self::assertStringContainsString('<html lang="'.$language.'">', $html);
        self::assertSame($fill($text['subject']), $mail->getSubject());
        foreach (['title', 'text', 'note'] as $part) {
            self::assertStringContainsString(htmlspecialchars($fill($text[$part])), $html);
            self::assertStringContainsString($fill($text[$part]), $plain);
        }
        if (AccountMail::CODE === $type) {
            self::assertStringNotContainsString('href=', $html, 'The code mail has no button.');
            self::assertMatchesRegularExpression('/^482913$/m', $plain);
            self::assertStringContainsString('>482913<', $html);

            return;
        }
        $expected = $link ?? 'https://example.com/'.$language.'/';
        self::assertStringContainsString($fill($text['button']), $html);
        self::assertStringContainsString('href="'.htmlspecialchars($expected), $html);
        self::assertStringContainsString($expected, $plain);
        if (null !== $link) {
            // The link written under the button of an expected action.
            self::assertStringContainsString('>'.htmlspecialchars($link).'</a>', $html);
        }
    }

    public function testTheLinkIsTheFirstAddressOfTheText(): void
    {
        [, $plain] = self::bodies($this->mail('preprod')->build(AccountMail::RESET_PASSWORD, 'fr', 'ada@example.com', link: self::LINK));

        self::assertSame(1, preg_match('#https?://\S+#', $plain, $match));
        self::assertSame(self::LINK, $match[0]);
    }

    public function testAnAlertOpensItsAppPage(): void
    {
        $pages = [AccountMail::NEW_DEVICE => '/settings', AccountMail::PASSWORD_CHANGED => '/forgot-password', AccountMail::TWO_FACTOR_ON => '/legal/contact', AccountMail::PAUSED => '/login'];
        foreach ($pages as $type => $page) {
            [$html] = self::bodies($this->mail('prod')->build($type, 'fr', 'ada@example.com', self::VALUES));

            self::assertStringContainsString('href="https://example.com/fr'.$page.'"', $html);
        }
    }

    public function testOnlyAPreprodMailOpensWithItsBand(): void
    {
        foreach (['preprod' => true, 'prod' => false, 'dev' => false] as $environment => $band) {
            [$html, $plain] = self::bodies($this->mail($environment)->build(AccountMail::PAUSED, 'fr', 'ada@example.com'));

            self::assertSame($band, str_contains($html, French::COMMON['preprod']), $environment);
            self::assertSame($band, str_starts_with($plain, French::COMMON['preprod']), $environment);
        }
    }

    public function testNoImageNorFontComesFromAnotherSite(): void
    {
        $logo = tempnam(sys_get_temp_dir(), 'logo');
        self::assertIsString($logo);
        // Only its presence counts: the mail joins the file as it is.
        file_put_contents($logo, 'png');
        $mail = $this->mail('prod', $logo)->build(AccountMail::VERIFY_EMAIL, 'fr', 'ada@example.com', link: self::LINK);
        unlink($logo);
        [$html] = self::bodies($mail);

        self::assertSame(1, preg_match_all('/\bsrc="([^"]*)"/', $html, $sources));
        self::assertSame(['cid:logo'], $sources[1]);
        self::assertSame(['logo'], array_map(static fn ($part): ?string => $part->getFilename(), $mail->getAttachments()));
        self::assertDoesNotMatchRegularExpression('/<link|@import|url\(/i', $html);
    }

    public function testWithoutTheLogoTheNameStays(): void
    {
        $mail = $this->mail('prod')->build(AccountMail::PAUSED, 'fr', 'ada@example.com');
        [$html] = self::bodies($mail);

        self::assertStringNotContainsString('<img', $html);
        self::assertStringContainsString(htmlspecialchars('MenuChef'), $html);
        self::assertSame([], $mail->getAttachments());
    }

    public function testAnAlertGivesItsDateInFullWithTheZone(): void
    {
        [, $plain] = self::bodies($this->mail('prod')->build(AccountMail::PASSWORD_CHANGED, 'fr', 'ada@example.com'));

        self::assertMatchesRegularExpression('/^Date : \d{1,2} (janvier|février|mars|avril|mai|juin|juillet|août|septembre|octobre|novembre|décembre) \d{4} à \d{2}:\d{2} \(heure de \p{L}[\p{L} _-]*\)$/mu', $plain);
    }

    public function testTheDeletionDateIsWrittenWithoutItsHour(): void
    {
        [, $plain] = self::bodies($this->mail('prod')->build(AccountMail::INACTIVE, 'fr', 'ada@example.com', ['{deleted_on}' => new \DateTimeImmutable('2027-01-29')]));

        self::assertMatchesRegularExpression('/^Supprimé le : 29 janvier 2027$/m', $plain);
    }

    public function testWhatTheUserTypedIsEscaped(): void
    {
        [$html] = self::bodies($this->mail('prod')->build(AccountMail::NEW_DEVICE, 'fr', 'ada@example.com', ['{device}' => '<img src=x>']));

        self::assertStringNotContainsString('<img src=x>', $html);
        self::assertStringContainsString('&lt;img src=x&gt;', $html);
    }

    public function testTheSenderTakesTheProjectNameWhenItHasNone(): void
    {
        self::assertSame('MenuChef', $this->mail('prod')->build(AccountMail::PAUSED, 'fr', 'ada@example.com')->getFrom()[0]->getName());
        $named = new AccountMail(self::getContainer()->get(MailerInterface::class), self::getContainer()->get(Environment::class), 'Preprod <no-reply@example.com>', 'https://example.com', 'preprod', '');
        self::assertSame('Preprod', $named->build(AccountMail::PAUSED, 'fr', 'ada@example.com')->getFrom()[0]->getName());
    }

    public function testAnUnknownLanguageGetsTheEnglishTexts(): void
    {
        self::assertSame(English::MAILS['paused']['subject'], $this->mail('prod')->build(AccountMail::PAUSED, 'de', 'ada@example.com')->getSubject());
    }

    private function mail(string $environment, string $logo = ''): AccountMail
    {
        return new AccountMail(self::getContainer()->get(MailerInterface::class), self::getContainer()->get(Environment::class), 'no-reply@example.com', 'https://example.com', $environment, $logo);
    }

    /**
     * @return array{string, string}
     */
    private static function bodies(Email $mail): array
    {
        return [(string) $mail->getHtmlBody(), (string) $mail->getTextBody()];
    }
}
