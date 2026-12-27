<?php

declare(strict_types=1);

namespace App\Admin\Log;

use App\Entity\AdminLog;

/**
 * A line of the admin log in plain words.
 */
final readonly class AdminLogLine
{
    public function __construct(
        public AdminLog $log,
        public string $on,
        public string $change,
        // Null once the account is gone.
        public ?int $accountId,
    ) {
    }

    public function entity(): string
    {
        return self::shortName($this->log->getEntity());
    }

    public function tone(): string
    {
        return match ($this->log->getAction()) {
            'create' => 'success',
            'update' => 'accent',
            'delete' => 'danger',
            default => 'neutral',
        };
    }

    public static function shortName(string $entity): string
    {
        return substr((string) strrchr('\\'.$entity, '\\'), 1);
    }
}
