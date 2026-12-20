<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mime\Email;

final class ErrorReportTest extends WebTestCase
{
    public function testAReportIsMailedToTheTeam(): void
    {
        $client = self::createClient();
        $client->jsonRequest('POST', '/api/error-reports', [
            'code' => '500',
            'page' => '/fr/orders',
            'lastRequest' => "GET /api/orders 500\r\nBcc: someone@example.com",
            'referrer' => '   ',
            'language' => 'fréééééééé-cut',
            'unknown' => 'dropped',
        ]);

        self::assertResponseStatusCodeSame(204);
        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        self::assertSame('Error 500 on /fr/orders', $email->getSubject());
        self::assertSame('errors@menuchef.home.tabularium.fr', $email->getTo()[0]->getAddress());
        $text = (string) $email->getTextBody();
        // One labelled line per field, in the order of FIELDS, cut by characters and not bytes.
        self::assertStringStartsWith("code:        500\npage:        /fr/orders\nlanguage:    fréééééééé\n", $text);
        self::assertMatchesRegularExpression('/\nreceivedAt:  \d{4}-\d\d-\d\dT/', $text);
        self::assertStringContainsString('GET /api/orders 500 Bcc:', $text);
        self::assertStringNotContainsString('dropped', $text);
        self::assertStringNotContainsString('referrer:', $text);
    }

    public function testAReportWithoutAnHttpCodeIsRefused(): void
    {
        $client = self::createClient();
        $client->jsonRequest('POST', '/api/error-reports', ['code' => 'oops', 'page' => '/fr']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('{"error":"invalid_code"}', $client->getResponse()->getContent());
        self::assertEmailCount(0);
    }
}
