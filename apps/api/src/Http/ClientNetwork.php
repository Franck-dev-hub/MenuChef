<?php

declare(strict_types=1);

namespace App\Http;

use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Request;

/**
 * The key of a limit per visitor: an IPv6 line holds a whole /64, so each of its addresses would get its own limit.
 */
final class ClientNetwork
{
    public static function of(Request $request): string
    {
        $ip = $request->getClientIp();

        return null === $ip ? '' : IpUtils::anonymize($ip, 0);
    }
}
