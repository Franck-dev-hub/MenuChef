<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestMatcherInterface;

// Sends a request with a bearer token to the stateless firewall, so it never opens a session.
final readonly class BearerRequest implements RequestMatcherInterface
{
    public function matches(Request $request): bool
    {
        return null !== self::token($request);
    }

    // A token stolen from a phone or a desktop must not open the back office: it needs a session.
    public static function token(Request $request): ?string
    {
        // Decoded as the router does: /%61dmin is /admin.
        if (1 === preg_match('#^/admin(/|$)#', rawurldecode($request->getPathInfo()))) {
            return null;
        }
        $header = (string) $request->headers->get('Authorization');

        return 1 === preg_match('/^Bearer ([0-9a-f]{64})$/', $header, $match) ? $match[1] : null;
    }
}
