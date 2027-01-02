<?php

declare(strict_types=1);

namespace App\Tests\Kitchen;

use App\Kitchen\Unit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UnitTest extends TestCase
{
    #[DataProvider('units')]
    public function testEachUnitConvertsToTheBaseOfItsFamily(Unit $unit, string $family, float $base): void
    {
        self::assertSame($family, $unit->family());
        self::assertSame($base, $unit->toBase(2));
    }

    /**
     * @param array{float, Unit} $expected
     */
    #[DataProvider('displays')]
    public function testDisplayPicksTheClearestUnitOfTheFamily(string $family, float $base, array $expected): void
    {
        self::assertSame($expected, Unit::display($family, $base));
    }

    /**
     * @return iterable<string, array{Unit, string, float}>
     */
    public static function units(): iterable
    {
        yield 'gram' => [Unit::Gram, 'mass', 2.0];
        yield 'kilogram' => [Unit::Kilogram, 'mass', 2000.0];
        yield 'millilitre' => [Unit::Millilitre, 'volume', 2.0];
        yield 'centilitre' => [Unit::Centilitre, 'volume', 20.0];
        yield 'litre' => [Unit::Litre, 'volume', 2000.0];
        yield 'piece' => [Unit::Piece, 'piece', 2.0];
        yield 'tablespoon' => [Unit::Tablespoon, 'volume', 30.0];
        yield 'teaspoon' => [Unit::Teaspoon, 'volume', 10.0];
        yield 'bunch' => [Unit::Bunch, 'bunch', 2.0];
        yield 'pinch' => [Unit::Pinch, 'pinch', 2.0];
    }

    /**
     * @return iterable<string, array{string, float, array{float, Unit}}>
     */
    public static function displays(): iterable
    {
        yield 'mass under a kilogram' => ['mass', 999.0, [999.0, Unit::Gram]];
        yield 'mass at a kilogram' => ['mass', 1000.0, [1.0, Unit::Kilogram]];
        yield 'volume under a litre' => ['volume', 999.0, [999.0, Unit::Millilitre]];
        yield 'volume at a litre' => ['volume', 1000.0, [1.0, Unit::Litre]];
        yield 'count stays in its unit' => ['piece', 3000.0, [3000.0, Unit::Piece]];
    }
}
