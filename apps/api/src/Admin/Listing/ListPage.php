<?php

declare(strict_types=1);

namespace App\Admin\Listing;

/**
 * One page of a list.
 *
 * @template T
 */
final readonly class ListPage
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        public ListRequest $request,
        public array $items,
        public int $total,
        public int $page,
        public int $size,
    ) {
    }

    /**
     * @template U
     *
     * @param list<U> $items
     *
     * @return self<U>
     */
    public function with(array $items): self
    {
        return new self($this->request, $items, $this->total, $this->page, $this->size);
    }

    public function first(): int
    {
        return ($this->page - 1) * $this->size + 1;
    }

    public function last(): int
    {
        return $this->first() + \count($this->items) - 1;
    }

    /**
     * @return list<int|null> the first page, the last, the ones around this one, null for a gap
     */
    public function links(): array
    {
        $count = max(1, (int) ceil($this->total / $this->size));
        $links = [];
        $previous = 0;
        foreach (range(1, $count) as $page) {
            if (1 !== $page && $count !== $page && abs($page - $this->page) > 1) {
                continue;
            }
            if ($page > $previous + 1) {
                $links[] = null;
            }
            $links[] = $page;
            $previous = $page;
        }

        return $links;
    }
}
