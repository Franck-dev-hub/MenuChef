<?php

declare(strict_types=1);

namespace App\Admin\Account;

use App\Entity\AccountDevice;
use Twig\Attribute\AsTwigFunction;

final readonly class DeviceName
{
    #[AsTwigFunction('admin_device_name')]
    public static function of(AccountDevice $device): string
    {
        if (AccountDevice::APP === $device->getKind()) {
            return trim($device->getSystem().' app');
        }
        $parts = array_filter([$device->getBrowser(), $device->getSystem()], static fn (?string $part): bool => null !== $part);

        return [] === $parts ? 'Unknown browser' : implode(', ', $parts);
    }
}
