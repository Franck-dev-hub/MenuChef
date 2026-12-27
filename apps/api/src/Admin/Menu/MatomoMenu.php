<?php

declare(strict_types=1);

namespace App\Admin\Menu;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(priority: 10)]
final readonly class MatomoMenu implements MenuSource
{
    public function items(): iterable
    {
        yield MenuItem::link('Options', 'Analytics', 'chart-column', '/matomo/');
    }
}
