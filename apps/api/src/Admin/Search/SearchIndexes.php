<?php

declare(strict_types=1);

namespace App\Admin\Search;

use Meilisearch\Client;
use Meilisearch\Exceptions\ApiException;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * What Meilisearch holds, for the back office.
 */
final readonly class SearchIndexes
{
    // Private characters, turned into <mark> once the text is escaped.
    public const string MARK = "\u{E000}";
    public const string END = "\u{E001}";
    private const int BATCH = 1000;

    /**
     * @param iterable<SearchIndex> $indexes
     */
    public function __construct(
        private Client $client,
        #[AutowireIterator(SearchIndex::TAG)] private iterable $indexes,
    ) {
    }

    public function get(string $uid): ?SearchIndex
    {
        return array_find([...$this->indexes], static fn (SearchIndex $index): bool => $index->uid() === $uid);
    }

    /**
     * @return list<array{label: string, total: int, results: list<SearchResult>}> the indexes with a match
     */
    public function search(string $words): array
    {
        $found = [];
        foreach ($this->indexes as $index) {
            $answer = $this->orNull(fn (): array => $this->client->index($index->uid())->rawSearch($words, [
                'limit' => 10,
                'attributesToHighlight' => ['*'],
                'attributesToCrop' => ['*'],
                'cropLength' => 20,
                'highlightPreTag' => self::MARK,
                'highlightPostTag' => self::END,
            ]));
            /** @var list<array<string, mixed>> $hits */
            $hits = \is_array($answer['hits'] ?? null) ? $answer['hits'] : [];
            $results = [];
            foreach ($hits as $hit) {
                /** @var array<string, mixed> $marked */
                $marked = \is_array($hit['_formatted'] ?? null) ? $hit['_formatted'] : $hit;
                unset($hit['_formatted']);
                $results[] = $index->result($hit, $marked);
            }
            if ([] !== $results) {
                $total = $answer['estimatedTotalHits'] ?? null;
                $found[] = ['label' => $index->label(), 'total' => \is_int($total) ? $total : \count($results), 'results' => $results];
            }
        }

        return $found;
    }

    /**
     * @return list<array{uid: string, label: string, indexed: int, stored: int, busy: bool, updatedAt: \DateTimeInterface|null}>
     */
    public function states(): array
    {
        $states = [];
        foreach ($this->indexes as $index) {
            $remote = $this->client->index($index->uid());
            $stats = $this->orNull($remote->stats(...));
            $indexed = $stats['numberOfDocuments'] ?? null;
            $states[] = [
                'uid' => $index->uid(),
                'label' => $index->label(),
                'indexed' => \is_int($indexed) ? $indexed : 0,
                'stored' => $index->count(),
                'busy' => true === ($stats['isIndexing'] ?? null),
                'updatedAt' => null === $stats ? null : $remote->fetchInfo()->getUpdatedAt(),
            ];
        }

        return $states;
    }

    // Meilisearch runs its tasks in order: emptied first, a row gone from the database leaves the index too.
    public function rebuild(SearchIndex $index): void
    {
        $remote = $this->client->index($index->uid());
        $remote->deleteAllDocuments();
        $batch = [];
        foreach ($index->documents() as $document) {
            $batch[] = $document;
            if (self::BATCH === \count($batch)) {
                $remote->addDocuments($batch, 'id');
                $batch = [];
            }
        }
        if ([] !== $batch) {
            $remote->addDocuments($batch, 'id');
        }
    }

    /**
     * @param callable(): array<mixed> $ask
     *
     * @return array<mixed>|null null for an index never built
     */
    private function orNull(callable $ask): ?array
    {
        try {
            return $ask();
        } catch (ApiException $error) {
            return 404 === $error->httpStatus ? null : throw $error;
        }
    }
}
