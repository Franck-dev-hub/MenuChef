<?php

declare(strict_types=1);

namespace App\Tests\PHPUnit\Integration;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

final class TrustedProxiesTest extends KernelTestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();
        // Booting the kernel trusts the proxies globally: later tests must start without any.
        Request::setTrustedProxies([], 0);
    }

    public function testProdKeepsTheHostOfARequestFromAPrivateProxy(): void
    {
        self::bootKernel(['environment' => 'prod', 'debug' => false]);

        $request = Request::create('/api', server: [
            'REMOTE_ADDR' => '172.18.0.5',
            'HTTP_HOST' => 'menuchef.example',
            'HTTP_X_FORWARDED_HOST' => 'attacker.test',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_FOR' => '198.51.100.9',
        ]);

        self::assertSame('menuchef.example', $request->getHost());
        self::assertTrue($request->isSecure());
        self::assertSame('198.51.100.9', $request->getClientIp());
    }
}
