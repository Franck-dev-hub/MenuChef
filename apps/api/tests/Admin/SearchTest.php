<?php

declare(strict_types=1);

namespace App\Tests\Admin;

use App\Admin\Search\SearchIndex;
use App\Admin\Search\SearchIndexes;
use App\Admin\Search\SearchResult;
use App\Entity\AdminLog;
use Meilisearch\Client;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Psr18Client;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class SearchTest extends AdminTestCase
{
    public function testWithoutAnyIndexThePagesSaySo(): void
    {
        $this->indexes([], []);
        $this->client->request('GET', '/admin/indexes');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.empty', 'No index yet');
    }

    public function testAResultMarksTheWordsFoundAndEscapesTheRest(): void
    {
        $this->indexes([$this->recipes()], [new JsonMockResponse(['hits' => [[
            'id' => 7,
            'name' => 'Carrot <b>cake</b>',
            '_formatted' => ['id' => '7', 'name' => SearchIndexes::MARK.'Carrot'.SearchIndexes::END.' <b>cake</b>'],
        ]], 'estimatedTotalHits' => 1])]);

        $crawler = $this->client->request('GET', '/admin/search?q=carot');

        self::assertSelectorTextContains('.card', '1 found');
        self::assertSelectorTextSame('.hits__mark', 'Carrot');
        self::assertSelectorNotExists('.hits b');
        self::assertSame('/recipes/7', $crawler->filter('.hits__link')->attr('href'));
    }

    public function testAnIndexNeverBuiltIsMissingItsRows(): void
    {
        $this->indexes([$this->recipes()], [new JsonMockResponse(['message' => 'Index not found', 'code' => 'index_not_found'], ['http_code' => 404])]);

        $this->client->request('GET', '/admin/indexes');

        self::assertSelectorTextContains('[data-label="State"]', '2 missing');
    }

    public function testMeilisearchDownIsSaidOnThePage(): void
    {
        $this->indexes([$this->recipes()], [new MockResponse('', ['error' => 'Connection refused'])]);

        $this->client->request('GET', '/admin/indexes');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.notice--danger', 'does not answer');
    }

    public function testARebuildEmptiesTheIndexFillsItAndIsLogged(): void
    {
        $calls = [];
        $answer = static function (string $method, string $url) use (&$calls): JsonMockResponse {
            $calls[] = $method.' '.parse_url($url, \PHP_URL_PATH);

            return new JsonMockResponse(['taskUid' => 1], ['http_code' => 202]);
        };
        $this->indexes([$this->recipes()], $answer);

        $this->client->request('POST', '/admin/indexes/recipes/rebuild');

        self::assertResponseRedirects('/admin/indexes');
        self::assertSame(['DELETE /indexes/recipes/documents', 'POST /indexes/recipes/documents'], $calls);
        self::assertSame(1, $this->entityManager->getRepository(AdminLog::class)->count(['action' => 'rebuild', 'entityId' => 'recipes']));
    }

    /**
     * @param list<SearchIndex>           $indexes
     * @param list<MockResponse>|callable $answers
     */
    private function indexes(array $indexes, array|callable $answers): void
    {
        $client = new Client('http://meilisearch', null, new Psr18Client(new MockHttpClient($answers)));
        self::getContainer()->set(SearchIndexes::class, new SearchIndexes($client, $indexes));
    }

    private function recipes(): SearchIndex
    {
        return new class implements SearchIndex {
            public function uid(): string
            {
                return 'recipes';
            }

            public function label(): string
            {
                return 'Recipes';
            }

            public function count(): int
            {
                return 2;
            }

            public function documents(): iterable
            {
                yield ['id' => 7, 'name' => 'Carrot cake'];
                yield ['id' => 8, 'name' => 'Soup'];
            }

            public function result(array $document, array $marked): SearchResult
            {
                $id = $document['id'] ?? 0;
                $name = $marked['name'] ?? '';

                return new SearchResult(\is_string($name) ? $name : '', 'Recipe', '/recipes/'.(\is_int($id) ? $id : 0));
            }
        };
    }
}
