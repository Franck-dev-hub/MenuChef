<?php

declare(strict_types=1);

namespace App\Privacy;

use App\Entity\AccountDevice;
use App\Entity\User;
use App\Security\Devices;

final readonly class DevicesData implements PersonalData
{
    public function __construct(private Devices $devices)
    {
    }

    public function key(): string
    {
        return 'devices';
    }

    public function export(User $user): array
    {
        return array_map(static fn (AccountDevice $device): array => [
            'kind' => $device->getKind(),
            'browser' => $device->getBrowser(),
            'system' => $device->getSystem(),
            'firstSeenAt' => $device->getCreatedAt()->format(\DATE_ATOM),
            'lastSeenAt' => $device->getLastSeenAt()->format(\DATE_ATOM),
        ], $this->devices->of($user));
    }
}
