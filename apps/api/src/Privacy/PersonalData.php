<?php

declare(strict_types=1);

namespace App\Privacy;

use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * One part of an account's data export: a project adds one per entity that holds personal data.
 */
#[AutoconfigureTag]
interface PersonalData
{
    // The key of this part in the exported JSON, such as "recipes".
    public function key(): string;

    /**
     * @return array<array-key, mixed> JSON-ready values only
     */
    public function export(User $user): array;
}
