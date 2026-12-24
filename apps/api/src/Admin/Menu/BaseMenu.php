<?php

declare(strict_types=1);

namespace App\Admin\Menu;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(priority: 100)]
final readonly class BaseMenu implements MenuSource
{
    public function items(): iterable
    {
        yield MenuItem::page('Overview', 'Dashboard', 'house', 'admin_dashboard');
        yield MenuItem::page('Accounts', 'Users', 'users', 'admin_user');
        yield MenuItem::page('Accounts', 'Feature interest', 'heart', 'admin_interest');
        yield MenuItem::page('Logs', 'Admin log', 'list-checks', 'admin_log');
        yield MenuItem::page('Logs', 'Security log', 'shield', 'admin_security');
        yield MenuItem::page('System', 'Health', 'activity', 'admin_health');
        yield MenuItem::page('System', 'Settings', 'settings', 'admin_settings');
    }
}
