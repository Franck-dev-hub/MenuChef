<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\User;
use App\Privacy\PersonalDataExport;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mime\Email;

final class AccountLanguageTest extends AccountTestCase
{
    public function testTheSettingsKeepALanguageOfTheProjectOnly(): void
    {
        [, $own] = self::twoLanguages();
        $this->client->loginUser($this->user);

        foreach (['xx-XX', null, ['fr']] as $refused) {
            self::assertSame(['error' => 'invalid_language'], $this->json('POST', '/api/auth/account/language', ['language' => $refused]));
            self::assertResponseStatusCodeSame(422);
        }
        $me = $this->json('GET', '/api/auth/me');
        self::assertArrayHasKey('language', $me);
        self::assertNull($me['language']);

        self::assertSame($own, $this->json('POST', '/api/auth/account/language', ['language' => $own])['language'] ?? null);
        self::assertSame($own, $this->json('GET', '/api/auth/me')['language'] ?? null);
    }

    public function testASignUpKeepsTheLanguageOfItsPage(): void
    {
        [$page] = self::twoLanguages();

        $this->json('POST', '/api/auth/register', ['username' => 'grace', 'email' => 'grace@example.com', 'password' => self::PASSWORD, 'language' => $page]);
        self::assertResponseStatusCodeSame(204);
        $this->json('POST', '/api/auth/register', ['username' => 'alan', 'email' => 'alan@example.com', 'password' => self::PASSWORD, 'language' => 'xx-XX']);
        self::assertResponseStatusCodeSame(204);

        self::assertSame($page, $this->account('grace@example.com')->getLanguage());
        self::assertNull($this->account('alan@example.com')->getLanguage());
    }

    public function testAForgottenPasswordMailsInTheAccountLanguage(): void
    {
        [$page, $own] = self::twoLanguages();
        $this->keep($own);

        $this->json('POST', '/api/auth/password/forgot', ['email' => self::EMAIL, 'language' => $page]);

        self::assertStringContainsString('/'.$own.'/reset-password?', $this->lastMail());
    }

    public function testWithoutALanguageOfTheProjectTheMailTakesThePage(): void
    {
        [$page] = self::twoLanguages();

        foreach ([null, 'xx-XX'] as $kept) {
            $this->keep($kept);
            $this->json('POST', '/api/auth/password/forgot', ['email' => self::EMAIL, 'language' => $page]);

            self::assertStringContainsString('/'.$page.'/reset-password?', $this->lastMail());
        }
    }

    public function testTheExportGivesTheLanguage(): void
    {
        [, $own] = self::twoLanguages();
        $this->keep($own);

        $export = self::getContainer()->get(PersonalDataExport::class)->of($this->account(self::EMAIL));

        self::assertSame($own, $export['account']['language'] ?? null);
    }

    // Written straight in the table: a language the project dropped can no longer be set otherwise.
    private function keep(?string $language): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->getConnection()->executeStatement('UPDATE app_user SET language = ?', [$language]);
        $entityManager->clear();
    }

    private function account(string $email): User
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        return self::getContainer()->get(UserRepository::class)->findOneByEmail($email) ?? self::fail('No account for '.$email);
    }

    private function lastMail(): string
    {
        $mails = self::getMailerMessages();
        $mail = end($mails);
        self::assertInstanceOf(Email::class, $mail);

        return (string) $mail->getTextBody();
    }
}
