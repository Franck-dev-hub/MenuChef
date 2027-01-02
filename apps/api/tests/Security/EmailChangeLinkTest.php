<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\User;
use App\Privacy\PersonalDataExport;
use App\Repository\UserRepository;

final class EmailChangeLinkTest extends AccountTestCase
{
    public function testALinkNeverMovesTheNextAccountOfTheAddress(): void
    {
        $this->client->loginUser($this->user);
        $kept = $this->askEmailChange('first@example.com');
        $this->json('POST', '/api/auth/email/confirm', $this->askEmailChange('second@example.com'));
        self::assertResponseStatusCodeSame(204);

        $this->json('POST', '/api/auth/register', ['username' => 'victim', 'email' => self::EMAIL, 'password' => self::NEW_PASSWORD]);
        self::assertResponseStatusCodeSame(204);
        $this->client->getCookieJar()->clear();
        $this->json('POST', '/api/auth/email/confirm', $kept);

        self::assertResponseStatusCodeSame(400);
        self::assertSame(self::EMAIL, $this->account('victim')->getEmail());
    }

    public function testANewPasswordKillsTheLinkAsTheNoticeSays(): void
    {
        $this->client->loginUser($this->user);
        $link = $this->askEmailChange('mallory@example.com');
        $this->json('POST', '/api/auth/account/password', ['current' => self::PASSWORD, 'password' => self::NEW_PASSWORD]);
        self::assertResponseStatusCodeSame(204);

        $this->json('POST', '/api/auth/email/confirm', $link);

        self::assertResponseStatusCodeSame(400);
        self::assertSame(self::EMAIL, $this->account('ada')->getEmail());
    }

    public function testTheExportLeavesOutThePreviousOwnerOfTheAddress(): void
    {
        $before = ['REMOTE_ADDR' => '203.0.113.77'];
        $this->json('POST', '/api/auth/login', ['login' => self::EMAIL, 'password' => 'wrong'], $before);
        $this->client->loginUser($this->user);
        $this->json('POST', '/api/auth/email/confirm', $this->askEmailChange('moved@example.com'), $before);
        self::assertResponseStatusCodeSame(204);
        // The log keeps whole seconds.
        sleep(1);

        $this->json('POST', '/api/auth/register', ['username' => 'grace', 'email' => self::EMAIL, 'password' => self::NEW_PASSWORD]);
        $this->client->getCookieJar()->clear();
        $this->json('POST', '/api/auth/login', ['login' => self::EMAIL, 'password' => 'wrong'], ['REMOTE_ADDR' => '198.51.100.1']);

        self::assertSame([['login_failed', '198.51.100.1']], $this->events('grace'));
        self::assertSame([['email_changed', '203.0.113.77']], $this->events('ada'));
    }

    /**
     * @return list<array{string, string}>
     */
    private function events(string $username): array
    {
        $log = self::getContainer()->get(PersonalDataExport::class)->of($this->account($username))['securityLog'];

        return array_values(array_map(static fn (array $event): array => [$event['type'], $event['ip']], $log));
    }

    private function account(string $username): User
    {
        return self::getContainer()->get(UserRepository::class)->findOneByUsername($username) ?? throw new \LogicException('No account.');
    }
}
