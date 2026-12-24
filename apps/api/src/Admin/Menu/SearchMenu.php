<?php

declare(strict_types=1);

namespace App\Admin\Menu;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(priority: 30)]
final readonly class SearchMenu implements MenuSource
{
    public function items(): iterable
    {
        yield MenuItem::page('Options', 'Search', 'search', 'admin_search');
        yield MenuItem::page('Options', 'Search index', 'database', 'admin_indexes');
    }
}
