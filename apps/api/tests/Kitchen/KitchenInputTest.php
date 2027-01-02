<?php

declare(strict_types=1);

namespace App\Tests\Kitchen;

use App\Kitchen\KitchenInput;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class KitchenInputTest extends TestCase
{
    /**
     * @param array<string, string> $errors
     */
    #[DataProvider('sizes')]
    public function testARecipeOverItsLimitsIsRefusedWholeNotCut(int $ingredients, int $steps, array $errors): void
    {
        [$data, $found] = KitchenInput::recipe([
            'name' => 'Curry',
            'servings' => 4,
            'ingredients' => array_fill(0, $ingredients, ['name' => 'Sel', 'quantity' => null]),
            'steps' => array_fill(0, $steps, 'Mélanger.'),
        ]);

        self::assertSame($errors, $found);
        self::assertSame([] === $errors, null !== $data);
    }

    /**
     * @return iterable<string, array{int, int, array<string, string>}>
     */
    public static function sizes(): iterable
    {
        yield 'no ingredient, the fridge is left aside' => [0, 0, []];
        yield 'at the limits' => [60, 40, []];
        yield 'one ingredient too many' => [61, 40, ['ingredients' => 'too_many']];
        yield 'one step too many' => [60, 41, ['steps' => 'too_many']];
    }
}
