<?php

declare(strict_types=1);

namespace App\Tests\Http;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class NativeCorsTest extends WebTestCase
{
    public function testThePreflightOfANativeBuildIsAnswered(): void
    {
        $client = self::createClient();
        $client->request('OPTIONS', '/health', server: [
            'HTTP_ORIGIN' => 'https://localhost',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        ]);

        self::assertResponseStatusCodeSame(204);
        self::assertResponseHeaderSame('Access-Control-Allow-Origin', 'https://localhost');
        $allowed = (string) $client->getResponse()->headers->get('Access-Control-Allow-Headers');
        self::assertStringContainsString('Authorization', $allowed);
        self::assertStringContainsString('X-Preprod-Auth', $allowed);
        self::assertResponseHeaderSame('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE');
        self::assertResponseNotHasHeader('Access-Control-Allow-Credentials');
    }

    public function testANativeBuildReadsTheAnswer(): void
    {
        $client = self::createClient();
        $client->request('GET', '/health', server: ['HTTP_ORIGIN' => 'app://menuchef']);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Access-Control-Allow-Origin', 'app://menuchef');
    }

    public function testAnyOtherOriginGetsNoCorsHeader(): void
    {
        $client = self::createClient();
        $client->request('GET', '/health', server: ['HTTP_ORIGIN' => 'https://evil.example']);

        self::assertResponseNotHasHeader('Access-Control-Allow-Origin');
        self::assertStringContainsString('Origin', (string) $client->getResponse()->headers->get('Vary'));
    }
}
