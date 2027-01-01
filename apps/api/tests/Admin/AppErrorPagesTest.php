<?php

declare(strict_types=1);

namespace App\Tests\Admin;

use Symfony\Component\HttpFoundation\Response;

final class AppErrorPagesTest extends AdminTestCase
{
    public function testARefusedOrMissingPageShowsTheOneOfTheApp(): void
    {
        self::assertStringContainsString('url=/error/404"', $this->page('/admin/nowhere', 404));

        $this->client->loginUser($this->bob);
        foreach (['/admin', '/admin/user'] as $path) {
            $page = $this->page($path, 403);
            self::assertStringContainsString('url=/error/403"', $page);
            self::assertStringNotContainsString('Access Denied', $page);
        }

        $this->client->getCookieJar()->clear();
        self::assertStringContainsString('url=/login"', $this->page('/admin', 401));
        self::assertResponseHeaderSame('Content-Type', 'text/html; charset=UTF-8');
    }

    public function testTheOtherAnswersStayAsTheyAre(): void
    {
        self::assertStringNotContainsString('http-equiv="refresh"', $this->page('/admin', 200));
        self::assertStringStartsNotWith('<!DOCTYPE html><html lang="en"><head><meta http-equiv', $this->page('/administrator', 404));

        $this->client->getCookieJar()->clear();
        self::assertSame('{"error":"not_logged_in"}', $this->page('/admin', 401, 'application/json'));
    }

    private function page(string $path, int $status, string $accept = 'text/html,*/*;q=0.8'): string
    {
        $this->client->request('GET', $path, server: ['HTTP_ACCEPT' => $accept]);
        self::assertResponseStatusCodeSame($status, Response::$statusTexts[$status].' expected for '.$path);

        return (string) $this->client->getResponse()->getContent();
    }
}
