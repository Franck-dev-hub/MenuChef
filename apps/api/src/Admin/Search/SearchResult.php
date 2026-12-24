<?php

declare(strict_types=1);

namespace App\Admin\Search;

final readonly class SearchResult
{
    public function __construct(
        public string $title,
        public string $text,
        // Its page in the app or the back office.
        public string $url,
    ) {
    }
}
