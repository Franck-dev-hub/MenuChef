<?php

declare(strict_types=1);

namespace App\Tests\Security;

final class AccountLoginLimitTest extends AccountTestCase
{
    public function testTenFailuresFromAnywhereMakeTheAccountWait(): void
    {
        $this->keepTheCounts();
        $this->json('POST', '/api/auth/login', ['login' => 'ada', 'password' => self::PASSWORD, '_remember_me' => true]);
        $remembered = $this->client->getCookieJar()->all();
        $this->client->getCookieJar()->clear();

        // The email or the username, the web or an app: one count.
        for ($try = 1; $try <= 10; ++$try) {
            $this->try($try, 'wrong', 0 === $try % 2 ? 'ada' : self::EMAIL, 0 === $try % 3 ? '/api/auth/token' : '/api/auth/login');
            self::assertResponseStatusCodeSame(401);
        }
        foreach (['/api/auth/login', '/api/auth/token'] as $path) {
            self::assertSame(['error' => 'too_many_attempts'], $this->try(99, self::PASSWORD, 'ada', $path));
            self::assertResponseStatusCodeSame(429);
            $wait = (int) $this->client->getResponse()->headers->get('Retry-After');
            self::assertGreaterThan(0, $wait);
            self::assertLessThanOrEqual(2 * 3600, $wait);
        }

        foreach ($remembered as $cookie) {
            if ('MOCKSESSID' !== $cookie->getName()) {
                $this->client->getCookieJar()->set($cookie);
            }
        }
        $this->json('GET', '/api/auth/me');
        self::assertResponseIsSuccessful();
    }

    public function testOneBlockedAddressDoesNotUseUpTheTriesOfTheAccount(): void
    {
        $this->keepTheCounts();
        for ($try = 0; $try < 30; ++$try) {
            $this->try(1, 'wrong');
        }
        self::assertResponseStatusCodeSame(429);

        $this->try(2, self::PASSWORD);

        self::assertResponseIsSuccessful();
    }

    public function testALoginGivesTheTriesBack(): void
    {
        $this->keepTheCounts();
        for ($round = 0; $round < 2; ++$round) {
            for ($try = 1; $try <= 9; ++$try) {
                $this->try(10 * $round + $try, 'wrong');
                self::assertResponseStatusCodeSame(401);
            }
            $this->try(10 * $round + 10, self::PASSWORD);
            self::assertResponseIsSuccessful();
            $this->client->getCookieJar()->clear();
        }
    }

    public function testAnUnknownLoginIsLimitedTheSameWay(): void
    {
        $this->keepTheCounts();
        for ($try = 1; $try <= 10; ++$try) {
            $this->try($try, 'wrong', 'nobody');
            self::assertResponseStatusCodeSame(401);
        }

        $this->try(11, 'wrong', 'Nobody');

        self::assertResponseStatusCodeSame(429);
    }

    /**
     * @return array<string, mixed>
     */
    private function try(int $address, string $password, string $login = 'ada', string $path = '/api/auth/login'): array
    {
        return $this->json('POST', $path, ['login' => $login, 'password' => $password], ['REMOTE_ADDR' => '203.0.113.'.$address]);
    }
}
