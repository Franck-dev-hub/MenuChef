<?php

declare(strict_types=1);

namespace App\Admin\Menu;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Adds pages to the back office's menu. A project writes its own in src/.
 */
#[AutoconfigureTag(self::TAG)]
interface MenuSource
{
    public const string TAG = 'app.admin_menu';

    /**
     * @return iterable<MenuItem>
     */
    public function items(): iterable;
}
