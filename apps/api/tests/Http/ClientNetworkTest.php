<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Http\ClientNetwork;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class ClientNetworkTest extends TestCase
{
    #[TestWith(['203.0.113.7', '203.0.113.7'])]
    #[TestWith(['2001:db8:1:2:3:4:5:6', '2001:db8:1:2::'])]
    #[TestWith(['2001:db8:1:2:ffff::1', '2001:db8:1:2::'])]
    #[TestWith(['', ''])]
    public function testAnIpv6LineCountsAsOneVisitor(string $ip, string $network): void
    {
        $request = new Request(server: '' === $ip ? [] : ['REMOTE_ADDR' => $ip]);

        self::assertSame($network, ClientNetwork::of($request));
    }
}
