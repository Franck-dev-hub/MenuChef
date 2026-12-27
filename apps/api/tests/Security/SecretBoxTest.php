<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\TwoFactor\SecretBox;
use PHPUnit\Framework\TestCase;

final class SecretBoxTest extends TestCase
{
    public function testASealedSecretOpensWithTheSameKeyOnly(): void
    {
        $sealed = new SecretBox('change-me', 'dev')->seal('JBSWY3DPEHPK3PXP');

        self::assertStringNotContainsString('JBSWY3DPEHPK3PXP', $sealed);
        self::assertSame('JBSWY3DPEHPK3PXP', new SecretBox('change-me', 'dev')->open($sealed));
        $this->expectException(\RuntimeException::class);
        new SecretBox('another key of the test', 'dev')->open($sealed);
    }

    public function testProdRefusesTheDevKey(): void
    {
        $this->expectException(\RuntimeException::class);

        new SecretBox('change-me', 'prod')->seal('JBSWY3DPEHPK3PXP');
    }

    public function testProdRefusesAMissingKey(): void
    {
        $this->expectException(\RuntimeException::class);

        new SecretBox(null, 'prod')->seal('JBSWY3DPEHPK3PXP');
    }
}
