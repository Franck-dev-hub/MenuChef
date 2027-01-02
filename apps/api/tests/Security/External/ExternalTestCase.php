<?php

declare(strict_types=1);

namespace App\Tests\Security\External;

use App\Entity\ExternalLogin;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\External\ExternalProviders;
use App\Tests\Mail\DefaultLanguageMails;
use App\Tests\Security\AccountTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mime\Email;

abstract class ExternalTestCase extends AccountTestCase
{
    use DefaultLanguageMails;

    protected FakeProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
        $this->provider = new FakeProvider();
        self::getContainer()->set(ExternalProviders::class, new ExternalProviders([$this->provider]));
    }

    /**
     * Goes to the provider and back, as $subject.
     *
     * @param array<string, mixed> $body
     *
     * @return array<string, string> the query the site gets
     */
    protected function travel(string $subject, array $body = [], string $start = '/api/auth/external/fake/start'): array
    {
        $answer = $this->json('POST', $start, $body);
        self::assertResponseIsSuccessful();
        self::assertIsString($answer['url']);

        return $this->comeBack($subject, $answer['url']);
    }

    /**
     * @return array<string, string>
     */
    protected function comeBack(string $subject, string $url): array
    {
        $this->client->request('GET', '/api/auth/external/fake/callback?'.http_build_query(['state' => self::query($url)['state'], 'code' => $subject]));
        self::assertResponseRedirects();

        return self::query((string) $this->client->getResponse()->headers->get('Location'));
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    protected function enter(string $subject, array $body = []): array
    {
        return $this->json('POST', '/api/auth/external/login', ['ticket' => $this->travel($subject)['code']] + $body);
    }

    protected function signIn(): void
    {
        $this->json('POST', '/api/auth/login', ['login' => self::EMAIL, 'password' => self::PASSWORD]);
        self::assertResponseIsSuccessful();
    }

    protected function account(string $email = self::EMAIL): User
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        return self::getContainer()->get(UserRepository::class)->findOneByEmail($email) ?? self::fail('No account for '.$email);
    }

    protected function logins(): int
    {
        return self::getContainer()->get(EntityManagerInterface::class)->getRepository(ExternalLogin::class)->count();
    }

    // The text of the last mail sent.
    protected function mail(string $subject): string
    {
        $mails = self::getMailerMessages();
        $mail = end($mails);
        self::assertInstanceOf(Email::class, $mail);
        self::assertSame($subject, $mail->getSubject());

        return (string) $mail->getTextBody();
    }

    /**
     * @return array<string, string>
     */
    protected static function query(string $url): array
    {
        parse_str((string) parse_url($url, \PHP_URL_QUERY), $query);

        return array_filter($query, \is_string(...));
    }
}
