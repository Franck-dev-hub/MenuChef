<?php

declare(strict_types=1);

namespace App\Admin\Search;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * A Meilisearch index the back office searches and rebuilds. A project writes one per content, in src/.
 */
#[AutoconfigureTag(self::TAG)]
interface SearchIndex
{
    public const string TAG = 'app.admin_search_index';

    /** The index in Meilisearch, such as "recipes". */
    public function uid(): string;

    public function label(): string;

    /** The rows of the database the index should hold. */
    public function count(): int;

    /**
     * @return iterable<array<string, mixed>> each with an "id"
     */
    public function documents(): iterable;

    /**
     * @param array<string, mixed> $document as indexed
     * @param array<string, mixed> $marked   the same fields, the words found marked: for the title and text
     */
    public function result(array $document, array $marked): SearchResult;
}
