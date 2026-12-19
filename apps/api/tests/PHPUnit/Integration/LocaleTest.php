<?php

declare(strict_types=1);

namespace App\Tests\PHPUnit\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LocaleTest extends WebTestCase
{
    /**
     * @return iterable<string, array{string, string, list<string>}>
     */
    public static function languages(): iterable
    {
        $french = ['Cette valeur ne doit pas être vide.', 'Le nombre de portions doit être supérieur à zéro.'];
        $english = ['This value should not be blank.', 'The number of servings must be greater than zero.'];

        // Request::create() sends an English Accept-Language by default: '' stands for no header.
        yield 'no header' => ['', 'en', $english];
        yield 'en' => ['en', 'en', $english];
        yield 'en-US' => ['en-US', 'en', $english];
        yield 'unsupported de' => ['de', 'en', $english];
        yield 'fr-FR' => ['fr-FR', 'fr', $french];
        yield 'first supported fr' => ['de, fr;q=0.8', 'fr', $french];
    }

    /**
     * @param list<string> $expectedMessages
     */
    #[DataProvider('languages')]
    public function testValidationMessagesFollowAcceptLanguage(string $acceptLanguage, string $expectedLanguage, array $expectedMessages): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/validation_probes', server: [
            'CONTENT_TYPE' => 'application/ld+json',
            'HTTP_ACCEPT' => 'application/ld+json',
            'HTTP_ACCEPT_LANGUAGE' => $acceptLanguage,
        ], content: '{"name": "", "servings": 0}');

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('Content-Language', $expectedLanguage);
        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertIsArray($body['violations']);
        self::assertSame($expectedMessages, array_column($body['violations'], 'message'));
    }
}
