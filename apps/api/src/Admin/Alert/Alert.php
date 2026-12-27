<?php

declare(strict_types=1);

namespace App\Admin\Alert;

/**
 * Something an admin has to look at, shown on the dashboard and counted beside its page in the menu.
 */
final readonly class Alert
{
    /**
     * @param string $route of the page that shows it, which the menu holds too
     * @param int    $count what the menu adds up
     */
    public function __construct(
        public string $label,
        public string $value,
        public string $route,
        public int $count = 1,
    ) {
    }
}
