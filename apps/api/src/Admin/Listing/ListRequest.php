<?php

declare(strict_types=1);

namespace App\Admin\Listing;

use Symfony\Component\HttpFoundation\Request;

/**
 * The search, filters, sort and page of a list, read from the URL: anything unknown is ignored.
 */
final readonly class ListRequest
{
    /**
     * @param array<string, string> $filters empty string when off
     */
    private function __construct(
        public string $search,
        public array $filters,
        public string $sort,
        public bool $descending,
        public int $page,
    ) {
    }

    /**
     * @param array<string, list<string>> $filters the values each filter takes
     * @param list<string>                $sorts
     * @param string                      $default a sort, with a leading "-" for descending
     */
    public static function of(Request $request, array $filters, array $sorts, string $default): self
    {
        $query = $request->query->all();
        $text = static fn (string $key): string => \is_string($query[$key] ?? null) ? trim($query[$key]) : '';
        $chosen = [];
        foreach ($filters as $name => $values) {
            $chosen[$name] = \in_array($text($name), $values, true) ? $text($name) : '';
        }
        $sort = \in_array(self::column($text('sort')), $sorts, true) ? $text('sort') : $default;

        return new self($text('q'), $chosen, self::column($sort), str_starts_with($sort, '-'), max(1, min(100_000, (int) $text('page'))));
    }

    public function isFiltered(): bool
    {
        return '' !== $this->search || [] !== array_filter($this->filters, static fn (string $value): bool => '' !== $value);
    }

    /**
     * The typed text anywhere in one of the columns, whatever its case and accents.
     *
     * @param list<string> $columns
     * @param string       $name    another one for a second search in the same query
     *
     * @return array{string, array<string, string>} the condition and its parameters: each one serves once
     */
    public function matches(array $columns, string $name = 'search'): array
    {
        // A typed % or _ is a character, not a wildcard.
        $pattern = '%'.addcslashes($this->search, '%_\\').'%';
        $conditions = $parameters = [];
        foreach ($columns as $rank => $column) {
            // The tables compare exactly: a search does not.
            $conditions[] = $column.' LIKE :'.$name.$rank.' COLLATE utf8mb4_unicode_ci';
            $parameters[$name.$rank] = $pattern;
        }

        return ['('.implode(' OR ', $conditions).')', $parameters];
    }

    public function sortKey(): string
    {
        return ($this->descending ? '-' : '').$this->sort;
    }

    /**
     * @return array<string, string> what a sort or page link keeps in its URL
     */
    public function query(): array
    {
        return array_filter(['q' => $this->search, ...$this->filters, 'sort' => $this->sortKey()], static fn (string $value): bool => '' !== $value);
    }

    private static function column(string $sort): string
    {
        return str_starts_with($sort, '-') ? substr($sort, 1) : $sort;
    }
}
