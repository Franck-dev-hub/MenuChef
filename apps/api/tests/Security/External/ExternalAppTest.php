<?php

declare(strict_types=1);

namespace App\Tests\Security\External;

use App\Security\External\ExternalStore;
use PHPUnit\Framework\Attributes\DataProvider;

// The apps go through the system browser, and trade the code for their token.
final class ExternalAppTest extends ExternalTestCase
{
    private const array APP = ['HTTP_ORIGIN' => 'https://localhost'];
    private const string VERIFIER = 'a-verifier-only-the-app-knows-0123456789abcd';

    #[DataProvider('returns')]
    public function testOnlyTheAppThatAskedCanUseTheCode(string $returnUri): void
    {
        $this->provider->email = 'grace@example.com';
        $location = $this->openBrowser($returnUri);

        self::assertStringStartsWith($returnUri.'?code=', $location);
        $ticket = self::query($location)['code'];
        self::assertSame(['error' => 'expired'], $this->json('POST', '/api/auth/external/token', ['ticket' => $ticket], self::APP));
        self::assertSame(['error' => 'expired'], $this->json('POST', '/api/auth/external/token', ['ticket' => $ticket, 'verifier' => 'guessed'], self::APP));
        self::assertSame(['error' => 'expired'], $this->json('POST', '/api/auth/external/login', ['ticket' => $ticket]), 'The browser does not log in either.');

        $answer = $this->json('POST', '/api/auth/external/token', ['ticket' => $ticket, 'verifier' => self::VERIFIER], self::APP);
        self::assertResponseIsSuccessful();
        self::assertIsString($answer['token']);
        self::assertSame([], $this->client->getResponse()->headers->getCookies());
        self::assertSame('grace', $this->json('GET', '/api/auth/me', [], self::APP + ['HTTP_AUTHORIZATION' => 'Bearer '.$answer['token']])['username'] ?? null);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function returns(): iterable
    {
        yield 'desktop' => ['http://127.0.0.1:49152/external-login'];
        yield 'Android' => ['fr.tabularium.menuchef://external-login'];
        yield 'Android preprod' => ['fr.tabularium.menuchef.preprod://external-login'];
    }

    public function testTheAddressOfTheAppOpensOnce(): void
    {
        $answer = $this->json('POST', '/api/auth/external/fake/start', $this->app('http://127.0.0.1:49152/external-login'), self::APP);
        self::assertIsString($answer['url']);
        self::assertSame([], $this->client->getResponse()->headers->getCookies(), 'The app is not the browser.');
        $this->client->request('GET', $answer['url']);
        self::assertResponseRedirects();
        self::assertStringStartsWith('https://fake.example/', (string) $this->client->getResponse()->headers->get('Location'));

        $this->client->request('GET', $answer['url']);

        self::assertResponseRedirects('/fr/external-login?error=expired');
    }

    #[DataProvider('strangers')]
    public function testTheCodeGoesToNoOtherAddress(string $returnUri): void
    {
        self::assertSame(['error' => 'invalid_return'], $this->json('POST', '/api/auth/external/fake/start', $this->app($returnUri), self::APP));
        self::assertResponseStatusCodeSame(400);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function strangers(): iterable
    {
        yield 'a site' => ['https://evil.example/external-login'];
        yield 'a host that only starts as the loopback' => ['http://127.0.0.1:80@evil.example/external-login'];
        yield 'another app' => ['com.evil.app://external-login'];
        yield 'none' => [''];
    }

    private function openBrowser(string $returnUri): string
    {
        $answer = $this->json('POST', '/api/auth/external/fake/start', $this->app($returnUri), self::APP);
        self::assertIsString($answer['url']);
        $this->client->request('GET', $answer['url']);
        self::assertResponseRedirects();
        $this->comeBack('sub-1', (string) $this->client->getResponse()->headers->get('Location'));

        return (string) $this->client->getResponse()->headers->get('Location');
    }

    /**
     * @return array<string, string>
     */
    private function app(string $returnUri): array
    {
        return ['challenge' => ExternalStore::challenge(self::VERIFIER), 'returnUri' => $returnUri];
    }
}
