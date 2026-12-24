<?php

declare(strict_types=1);

namespace App\Admin\Menu;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Twig\Attribute\AsTwigFunction;

final readonly class Menu
{
    /**
     * @param iterable<MenuSource> $sources
     */
    public function __construct(#[AutowireIterator(MenuSource::TAG)] private iterable $sources)
    {
    }

    /**
     * @return array<string, list<MenuItem>> by group, in the order the sources name them
     */
    #[AsTwigFunction('admin_menu')]
    public function groups(): array
    {
        $groups = [];
        foreach ($this->sources as $source) {
            foreach ($source->items() as $item) {
                $groups[$item->group][] = $item;
            }
        }

        return $groups;
    }
}
