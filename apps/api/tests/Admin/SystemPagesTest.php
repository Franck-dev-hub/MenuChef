<?php

declare(strict_types=1);

namespace App\Tests\Admin;

use App\Admin\Advisories;
use App\Admin\Maintenance;
use App\Entity\AccountActivity;
use App\Entity\AdminLog;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class SystemPagesTest extends AdminTestCase
{
    public function testTheHealthPageListsWhatItMeasuresAndTheVulnerabilities(): void
    {
        $this->findAdvisories();

        $this->client->request('GET', '/admin/health');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.table', 'Migrations waiting');
        self::assertSelectorTextContains('.notice[role=status]', 'vulnerabilities');
        self::assertSelectorTextContains('body', '1 high');
        self::assertSelectorTextContains('body', 'CVE-2026-2');
        self::assertSelectorTextNotContains('body', 'CVE-2000-1');
        self::assertSelectorNotExists('a[href^="javascript"]');
    }

    public function testTheDashboardAndTheMenuShowWhatToCheck(): void
    {
        $this->findAdvisories();

        $this->client->request('GET', '/admin');
        self::assertSelectorTextContains('.card--danger', 'Vulnerabilities');
        self::assertSelectorTextContains('.menu a[href="/admin/health"] .menu__count', 'to check');
    }

    public function testPackagistOutOfReachIsNotAskedOnEveryPage(): void
    {
        self::getContainer()->get(CacheItemPoolInterface::class)->clear();
        $packagist = new MockHttpClient(new MockResponse(info: ['error' => 'Host unreachable']));
        self::getContainer()->set('packagist.client', $packagist);
        $advisories = self::getContainer()->get(Advisories::class);

        self::assertNull($advisories->known());
        self::assertNull($advisories->found());
        self::assertNull($advisories->found());
        self::assertSame(1, $packagist->getRequestsCount());
    }

    public function testEachAccountCountsOnceADayOnTheDashboard(): void
    {
        self::getContainer()->get(CacheItemPoolInterface::class)->clear();
        $this->entityManager->createQuery('DELETE FROM '.AccountActivity::class)->execute();

        $this->client->request('GET', '/api/auth/me');
        $this->client->request('GET', '/api/auth/me');
        $this->client->request('GET', '/admin?period[logins]=day');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->entityManager->getRepository(AccountActivity::class)->count([]));
        self::assertSelectorTextContains('[name="period[logins]"] [selected]', 'Last 24 hours');
    }

    public function testTheDashboardCountsTheAccounts(): void
    {
        $this->client->request('GET', '/admin');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.stats', 'Accounts');
    }

    public function testVisitorsGetTheMessageAndTheReturnTimeOfTheMaintenance(): void
    {
        $until = new \DateTimeImmutable('tomorrow 09:00');
        $this->client->request('GET', '/admin/settings');
        self::assertSelectorExists('form[action="/admin/maintenance"] button:first-of-type[disabled]');
        $form = ['maintenance' => 'on', 'message' => ' New pages ', 'until' => $until->format('Y-m-d\TH:i')];
        try {
            $this->client->request('POST', '/admin/maintenance', $form);
            $this->client->request('POST', '/admin/maintenance', ['message' => str_repeat('é', 300)] + $form);
            $this->client->request('POST', '/admin/maintenance', $form);
            $this->client->request('POST', '/admin/maintenance', $form);

            $this->client->request('GET', '/admin/settings');
            self::assertInputValueSame('message', 'New pages');
            $this->client->request('GET', '/admin/admin-log?entity=maintenance');
            self::assertSame(['Changed message', 'Changed message', 'Turned on'], $this->client->getCrawler()->filter('[data-label="Change"]')->extract(['_text']));

            $this->client->request('POST', '/admin/maintenance', ['until' => '2020-01-01T09:00'] + $form);
            $this->client->followRedirect();
            self::assertSelectorTextContains('.notice--danger', 'already past');

            $this->client->getCookieJar()->clear();
            $this->client->request('GET', '/api/auth/me');
            self::assertResponseStatusCodeSame(503);
            self::assertSame(
                ['error' => 'maintenance', 'message' => 'New pages', 'until' => $until->format(\DATE_ATOM)],
                json_decode((string) $this->client->getResponse()->getContent(), true),
            );
        } finally {
            self::getContainer()->get(Maintenance::class)->turnOff();
        }
    }

    public function testAForeignSiteCannotPostToTheBackOffice(): void
    {
        $this->client->request('POST', '/admin/maintenance', ['maintenance' => 'on'], server: ['HTTP_SEC_FETCH_SITE' => 'cross-site']);
        self::assertResponseStatusCodeSame(403);
        $this->client->request('POST', $this->url('suspend'), server: ['HTTP_ORIGIN' => 'https://evil.example']);
        self::assertResponseStatusCodeSame(403);

        self::assertFalse($this->bob()->isSuspended());
        self::assertSame(0, $this->entityManager->getRepository(AdminLog::class)->count(['entity' => 'maintenance']));
    }

    public function testTheMaintenanceSwitchClosesTheApiToVisitorsOnly(): void
    {
        $this->client->request('POST', '/admin/maintenance', ['maintenance' => 'on']);
        try {
            self::assertResponseRedirects('/admin/settings');
            $this->client->request('GET', '/admin/user');
            self::assertSelectorTextContains('.notice[role=status]', 'Maintenance on');
            $this->client->request('GET', '/api');
            self::assertResponseStatusCodeSame(200);

            $this->client->getCookieJar()->clear();
            $this->client->request('GET', '/api');
            self::assertResponseStatusCodeSame(503);
            foreach (['/api/auth/me', '/%61pi/auth/me', '/api/auth/external/accounts'] as $path) {
                $this->client->request('GET', $path);
                self::assertResponseStatusCodeSame(503);
            }
            $this->client->request('POST', '/api/auth/login', server: ['CONTENT_TYPE' => 'application/json'], content: '{"login":"x@example.com","password":"wrong-password"}');
            self::assertResponseStatusCodeSame(401);
            // An admin without a password signs in through an outside account.
            $this->client->request('GET', '/api/auth/external');
            self::assertResponseIsSuccessful();
            $this->client->request('GET', '/api/auth/external/google/callback');
            self::assertResponseRedirects();
            $this->client->request('POST', '/api/auth/external/login', server: ['CONTENT_TYPE' => 'application/json'], content: '{}');
            self::assertResponseStatusCodeSame(409);
        } finally {
            $this->client->loginUser($this->admin);
            $this->client->request('POST', '/admin/maintenance', ['maintenance' => 'off']);
        }
        $this->client->getCookieJar()->clear();
        $this->client->request('GET', '/api');
        self::assertResponseStatusCodeSame(200);
        $this->client->loginUser($this->admin);
        $this->client->request('GET', '/admin/settings');
        self::assertSelectorTextContains('.card', 'Appearance');
        self::assertSelectorNotExists('.notice[role=status]');
        self::assertSame(2, $this->entityManager->getRepository(AdminLog::class)->count(['entity' => 'maintenance']));
    }

    private function findAdvisories(): void
    {
        self::getContainer()->get(CacheItemPoolInterface::class)->clear();
        self::getContainer()->set('packagist.client', new MockHttpClient(new JsonMockResponse(['advisories' => [
            'symfony/http-kernel' => [
                ['title' => 'Old one', 'cve' => 'CVE-2000-1', 'link' => 'https://example.com/1', 'affectedVersions' => '<2.0', 'severity' => 'critical'],
                ['title' => 'Current one', 'cve' => 'CVE-2026-2', 'link' => 'javascript:alert(1)', 'affectedVersions' => '>=2.0', 'severity' => 'high'],
            ],
        ]])));
    }
}
