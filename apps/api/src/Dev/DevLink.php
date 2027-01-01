<?php

declare(strict_types=1);

namespace App\Dev;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * A tool of the dev stack, listed in the environment toolbar: each option brings its own.
 */
#[AutoconfigureTag(self::TAG)]
interface DevLink
{
    public const string TAG = 'app.dev_link';

    public function label(): string;

    public function path(): string;

    public function icon(): DevLinkIcon;
}
