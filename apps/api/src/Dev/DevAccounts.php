<?php

declare(strict_types=1);

namespace App\Dev;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * The accounts the environment toolbar opens in one click: the auth option brings them.
 */
#[AutoconfigureTag(self::TAG)]
interface DevAccounts
{
    public const string TAG = 'app.dev_accounts';

    /**
     * @return list<DevAccount>
     */
    public function all(): array;
}
