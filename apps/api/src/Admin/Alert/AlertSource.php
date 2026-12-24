<?php

declare(strict_types=1);

namespace App\Admin\Alert;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Tells what needs an admin. A project writes its own in src/.
 */
#[AutoconfigureTag(self::TAG)]
interface AlertSource
{
    public const string TAG = 'app.admin_alert';

    /**
     * @param bool $fast true for the menu, on every page: nothing slow, such as a call to another host
     *
     * @return iterable<Alert>
     */
    public function alerts(bool $fast): iterable;
}
