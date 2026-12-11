<?php

declare(strict_types=1);

namespace App\Tests\PHPUnit\Integration;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ApiDocsTest extends WebTestCase
{
    public function testOpenApiDocumentationResponds(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/docs.jsonopenapi');

        self::assertResponseStatusCodeSame(200);
        $document = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($document);
        self::assertArrayHasKey('openapi', $document);
    }
}
