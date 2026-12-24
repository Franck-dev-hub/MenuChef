<?php

declare(strict_types=1);

namespace App\Tests\Admin;

use App\Entity\AccountDeletion;
use App\Entity\AdminLog;
use Symfony\Component\DomCrawler\Crawler;

final class UserListTest extends AdminTestCase
{
    public function testARowHoldsItsButtonsExceptOnesOwn(): void
    {
        $this->client->request('GET', '/admin/user');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('tr[data-id="'.$this->bob->getId().'"] a[href$="/admin/user/'.$this->bob->getId().'?open=delete"]');
        self::assertSelectorNotExists('tr[data-id="'.$this->admin->getId().'"] a[href*="open="]');
    }

    public function testTheListIsFilteredSearchedAndSorted(): void
    {
        $this->bob->suspend();
        $this->entityManager->flush();

        foreach ([
            '' => ['ada', 'bob'],
            'q=BOB' => ['bob'],
            'q=b_b' => [],
            'status=suspended' => ['bob'],
            'status=active' => ['ada'],
            'status=admin' => ['ada'],
            'two_factor=on' => ['ada'],
            'two_factor=off' => ['bob'],
            'sort=-name' => ['bob', 'ada'],
            'sort=-last' => ['bob', 'ada'],
            'sort=password' => ['ada', 'bob'],
            'page=99' => ['ada', 'bob'],
        ] as $query => $expected) {
            $crawler = $this->client->request('GET', '/admin/user?'.$query);
            self::assertResponseIsSuccessful($query);
            self::assertSame($expected, $crawler->filter('.account__name')->each(static fn (Crawler $name): string => $name->text()), $query);
        }
        self::assertSelectorTextContains('.pages__count', '1 to 2 of 2');
    }

    public function testTheListShowsADeletionTheOwnerScheduled(): void
    {
        $deletion = new AccountDeletion($this->bob);
        $this->entityManager->persist($deletion);
        $this->bob->pause();
        $this->entityManager->flush();

        $this->client->request('GET', '/admin/user?status=deletion');

        self::assertSelectorTextSame('tr[data-id="'.$this->bob->getId().'"] .layout__badges', 'Deleted on '.$deletion->getDueAt()->format('d/m/Y'));
    }

    public function testTheCsvExportKeepsFormulasAsTextAndIsLogged(): void
    {
        $this->bob->rename('=cmd');
        $this->entityManager->flush();

        $this->client->request('GET', '/admin/user/export.csv');
        $csv = $this->client->getInternalResponse()->getContent();

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/csv; charset=utf-8');
        self::assertStringContainsString("'=cmd,bob@example.com", $csv);
        self::assertStringNotContainsString('$2y$', $csv);
        self::assertSame(1, $this->entityManager->getRepository(AdminLog::class)->count(['action' => 'export', 'entityId' => '*']));
    }

    public function testTheQuickJumpFindsTheAccounts(): void
    {
        $find = function (string $words): mixed {
            $this->client->request('GET', '/admin/jump', ['q' => $words]);
            self::assertResponseIsSuccessful();

            return json_decode((string) $this->client->getResponse()->getContent(), true);
        };

        self::assertSame([['label' => 'bob', 'detail' => 'bob@example.com', 'url' => $this->url('')]], $find('BOB@'));
        self::assertSame([], $find(' '));
        self::assertSame([], $find('%'));

        $this->client->loginUser($this->bob);
        $this->client->request('GET', '/admin/jump?q=ada');
        self::assertResponseStatusCodeSame(403);
    }

    public function testTheCsvExportFollowsTheFilters(): void
    {
        $this->bob->suspend();
        $this->entityManager->flush();
        $crawler = $this->client->request('GET', '/admin/user?status=suspended&page=7');

        $this->client->click($crawler->filter('[data-live-link]')->link());
        $csv = $this->client->getInternalResponse()->getContent();

        self::assertStringContainsString('bob@example.com', $csv);
        self::assertStringNotContainsString('ada@example.com', $csv);
        $this->client->request('GET', '/admin/admin-log?action=export');
        self::assertSelectorTextSame('[data-label="On"]', 'some accounts');
        self::assertSelectorTextSame('[data-label="Change"]', 'CSV export, status suspended');
    }
}
