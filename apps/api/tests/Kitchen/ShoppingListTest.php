<?php

declare(strict_types=1);

namespace App\Tests\Kitchen;

use App\Entity\Recipe;
use App\Entity\User;
use App\Entity\WeekRecipe;
use App\Kitchen\Line;
use App\Kitchen\ShoppingList;
use App\Kitchen\Unit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ShoppingListTest extends TestCase
{
    public function testNeedsScaleEachRecipeToItsServingsOfTheWeek(): void
    {
        $user = new User('ada@example.com', 'ada');
        $recipe = new Recipe($user);
        $recipe->rewrite('Curry', 4, [
            ['name' => 'Lait de coco', 'quantity' => 400.0, 'unit' => Unit::Millilitre],
            ['name' => 'Sel', 'quantity' => null, 'unit' => null],
        ], []);

        $needs = ShoppingList::needs([new WeekRecipe($user, $recipe, 2)]);

        self::assertEquals([new Line('Lait de coco', 200.0, Unit::Millilitre), new Line('Sel', null, null)], $needs);
    }

    /**
     * @param list<Line>                 $needs
     * @param list<Line>                 $stock
     * @param list<array<string, mixed>> $items
     */
    #[DataProvider('lists')]
    public function testTheListIsWhatTheWeekNeedsLessTheFridge(array $needs, array $stock, array $items, int $covered): void
    {
        self::assertEquals(['items' => $items, 'covered' => $covered], ShoppingList::compute($needs, $stock));
    }

    public static function lists(): iterable
    {
        yield 'units of one family add up' => [
            [new Line('Courgettes', 1, Unit::Kilogram), new Line('courgettes ', 200, Unit::Gram)],
            [],
            [['name' => 'Courgettes', 'quantity' => 1.2, 'unit' => 'kg', 'inFridge' => null]],
            0,
        ];
        yield 'a third of a recipe reads as a cook writes it' => [
            [new Line('Farine', 400 / 3, Unit::Gram), new Line('Œufs', 4 / 3, Unit::Piece)],
            [],
            [
                ['name' => 'Farine', 'quantity' => 135.0, 'unit' => 'g', 'inFridge' => null],
                ['name' => 'Œufs', 'quantity' => 1.5, 'unit' => 'piece', 'inFridge' => null],
            ],
            0,
        ];
        yield 'spoons add up in millilitres' => [
            [new Line('Cumin', 1, Unit::Tablespoon), new Line('cumin', 1, Unit::Teaspoon)],
            [],
            [['name' => 'Cumin', 'quantity' => 20.0, 'unit' => 'ml', 'inFridge' => null]],
            0,
        ];
        yield 'a bottle in the fridge covers spoons' => [
            [new Line("Huile d'olive", 4, Unit::Tablespoon)],
            [new Line("huile d'olive", 1, Unit::Litre)],
            [],
            1,
        ];
        yield 'the fridge covers part of a need' => [
            [new Line('Épinards frais', 200, Unit::Gram)],
            [new Line('épinards frais', 150, Unit::Gram)],
            [['name' => 'Épinards frais', 'quantity' => 50.0, 'unit' => 'g', 'inFridge' => ['quantity' => 150.0, 'unit' => 'g']]],
            0,
        ];
        yield 'the fridge covers a whole need' => [
            [new Line('Lait', 50, Unit::Centilitre)],
            [new Line('Lait', 1, Unit::Litre)],
            [],
            1,
        ];
        yield 'two families stay two lines' => [
            [new Line('Coriandre', 1, Unit::Bunch), new Line('Coriandre', 10, Unit::Gram)],
            [],
            [
                ['name' => 'Coriandre', 'quantity' => 1.0, 'unit' => 'bunch', 'inFridge' => null],
                ['name' => 'Coriandre', 'quantity' => 10.0, 'unit' => 'g', 'inFridge' => null],
            ],
            0,
        ];
        yield 'an ingredient without quantity is bought only when absent' => [
            [new Line('Sel', null, null), new Line('Poivre', null, null)],
            [new Line('Sel', 1, Unit::Pinch)],
            [['name' => 'Poivre', 'quantity' => null, 'unit' => null, 'inFridge' => null]],
            1,
        ];
        yield 'a fridge line without quantity covers any amount' => [
            [new Line('Huile', 4, Unit::Tablespoon)],
            [new Line('huile', null, null)],
            [],
            1,
        ];
    }
}
