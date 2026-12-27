<?php

declare(strict_types=1);

namespace App\Admin\Log;

use App\Entity\AdminLog;
use App\Entity\TwoFactor;
use App\Entity\User;

/**
 * What a line of the admin log did, in a few words.
 */
final readonly class ChangeSummary
{
    public static function of(AdminLog $log): string
    {
        return match ($log->getAction()) {
            'create' => 'Created',
            'delete' => TwoFactor::class === $log->getEntity() ? '2FA turned off' : 'Deleted',
            'export' => '*' === $log->getEntityId() ? 'CSV export'.self::filters($log->getChanges()) : 'Data export',
            'update' => match ($log->getEntity()) {
                User::class => self::account($log->getChanges()),
                'maintenance' => self::maintenance($log->getChanges()),
                default => self::fields($log->getChanges()),
            },
            'retry' => 'Tried again',
            'rebuild' => 'Rebuilt',
            default => ucfirst($log->getAction()),
        };
    }

    /**
     * @param array<string, array{mixed, mixed}|'hidden'> $changes
     */
    private static function account(array $changes): string
    {
        $suspended = $changes['suspendedAt'] ?? null;
        $device = $changes['device'] ?? null;

        return match (true) {
            \is_array($suspended) => null === $suspended[1] ? 'Reactivated' : 'Suspended',
            \is_array($device) && \is_string($device[0]) => 'Signed out of '.$device[0],
            isset($changes['roles']) => 'Roles changed',
            ['sessionStamp'] === array_keys($changes) => 'Signed out everywhere',
            default => self::fields($changes),
        };
    }

    /**
     * @param array<string, array{mixed, mixed}|'hidden'> $changes
     */
    private static function maintenance(array $changes): string
    {
        $on = $changes['on'] ?? null;

        return match (true) {
            !\is_array($on) => self::fields($changes),
            true === $on[1] => 'Turned on',
            default => 'Turned off',
        };
    }

    /**
     * @param array<string, array{mixed, mixed}|'hidden'> $changes
     */
    private static function filters(array $changes): string
    {
        $filters = '';
        foreach ($changes as $name => $change) {
            $filters .= \is_array($change) && \is_string($change[1]) ? ', '.str_replace('_', ' ', $name).' '.$change[1] : '';
        }

        return $filters;
    }

    /**
     * @param array<string, array{mixed, mixed}|'hidden'> $changes
     */
    private static function fields(array $changes): string
    {
        return [] === $changes ? 'Changed' : 'Changed '.implode(', ', array_keys($changes));
    }
}
