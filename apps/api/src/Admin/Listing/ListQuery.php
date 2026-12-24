<?php

declare(strict_types=1);

namespace App\Admin\Listing;

/**
 * Where a list finds its entities: an SQL source, so that filters on JSON or on a joined table stay simple.
 *
 * @template T of object
 */
final readonly class ListQuery
{
    /**
     * @param class-string<T>       $class
     * @param string                $from       the table with its alias, and its joins
     * @param string                $id         the integer id column
     * @param list<string>          $where      joined with AND
     * @param array<string, string> $parameters
     * @param array<string, string> $columns    by sort of the request
     */
    public function __construct(
        public string $class,
        public ListRequest $request,
        public string $from,
        public string $id,
        public array $where,
        public array $parameters,
        public array $columns,
    ) {
    }

    public function source(): string
    {
        return ' FROM '.$this->from.([] === $this->where ? '' : ' WHERE '.implode(' AND ', $this->where));
    }

    public function ids(): string
    {
        $direction = $this->request->descending ? 'DESC' : 'ASC';

        // The id settles equal values: without it, a row may show on two pages.
        return \sprintf('SELECT %s%s ORDER BY %s %s NULLS LAST, %1$s %4$s', $this->id, $this->source(), $this->columns[$this->request->sort], $direction);
    }
}
