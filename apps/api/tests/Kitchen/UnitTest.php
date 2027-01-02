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

    #[DataProvider('roundings')]
    public function testAQuantityIsRoundedAsACookReadsIt(Unit $unit, float $quantity, float $readable): void
    {
        self::assertSame($readable, $unit->readable($quantity));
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
     * @return iterable<string, array{Unit, float, float}>
     */
    public static function roundings(): iterable
    {
        yield 'grams to the unit' => [Unit::Gram, 12.4, 12.0];
        yield 'never zero gram' => [Unit::Gram, 0.3, 1.0];
        yield 'grams by five from 100' => [Unit::Gram, 133.33, 135.0];
        yield 'millilitres by five from 100' => [Unit::Millilitre, 102.4, 100.0];
        yield 'millilitres under 100' => [Unit::Millilitre, 99.6, 100.0];
        yield 'kilograms to two decimals' => [Unit::Kilogram, 1.3333, 1.33];
        yield 'centilitres to two decimals' => [Unit::Centilitre, 2.666, 2.67];
        yield 'litres to two decimals' => [Unit::Litre, 0.125, 0.13];
        yield 'a tablespoon to the quarter' => [Unit::Tablespoon, 0.67, 0.75];
        yield 'a tablespoon down to the nearest quarter' => [Unit::Tablespoon, 1.1, 1.0];
        yield 'never zero teaspoon' => [Unit::Teaspoon, 0.1, 0.25];
        yield 'a piece to the half' => [Unit::Piece, 1.33, 1.5];
        yield 'never zero piece' => [Unit::Piece, 0.2, 0.5];
        yield 'a bunch to the half' => [Unit::Bunch, 2.2, 2.0];
        yield 'a pinch up to the whole' => [Unit::Pinch, 0.4, 1.0];
        yield 'a whole pinch stays' => [Unit::Pinch, 2.0, 2.0];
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
