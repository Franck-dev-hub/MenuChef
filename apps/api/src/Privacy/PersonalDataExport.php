<?php

declare(strict_types=1);

namespace App\Privacy;

use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

// The answer to a GDPR access request: every part, under its key.
final readonly class PersonalDataExport
{
    /**
     * @param iterable<PersonalData> $parts
     */
    public function __construct(
        #[AutowireIterator(PersonalData::class)]
        private iterable $parts,
    ) {
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public function of(User $user): array
    {
        $export = [];
        foreach ($this->parts as $part) {
            $export[$part->key()] = $part->export($user);
        }

        return $export;
    }
}
