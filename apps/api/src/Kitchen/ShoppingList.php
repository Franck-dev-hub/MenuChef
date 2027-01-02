<?php

declare(strict_types=1);

namespace App\Kitchen;

use App\Entity\WeekRecipe;

// What the week's recipes need, less what the fridge holds. Computed on each read, never stored.
final class ShoppingList
{
    /**
     * @param iterable<WeekRecipe> $week
     *
     * @return list<Line>
     */
    public static function needs(iterable $week): array
    {
        $lines = [];
        foreach ($week as $picked) {
            $recipe = $picked->getRecipe();
            $scale = $picked->getServings() / max(1, $recipe->getServings());
            foreach ($recipe->getIngredients() as $ingredient) {
                $quantity = $ingredient->getQuantity();
                $lines[] = new Line($ingredient->getName(), null === $quantity ? null : $quantity * $scale, $ingredient->getUnit());
            }
        }

        return $lines;
    }

    /**
     * @param list<Line> $needs
     * @param list<Line> $stock
     *
     * @return array{items: list<array{name: string, quantity: ?float, unit: ?string, inFridge: ?array{quantity: float, unit: string}}>, covered: int}
     */
    public static function compute(array $needs, array $stock): array
    {
        $wanted = self::sum($needs);
        $held = self::sum($stock);
        $names = array_map(static fn (Line $line): string => IngredientName::key($line->name), $stock);
        // A fridge line without a quantity says "there is some": it covers any amount.
        $unmeasured = array_map(static fn (Line $line): string => IngredientName::key($line->name), array_filter($stock, static fn (Line $line): bool => null === $line->quantity));
        $items = [];
        $covered = 0;
        foreach ($wanted as $key => [$line, $base]) {
            $family = $line->family();
            if ('any' === $family) {
                \in_array(IngredientName::key($line->name), $names, true) ? ++$covered : $items[] = ['name' => $line->name, 'quantity' => null, 'unit' => null, 'inFridge' => null];

                continue;
            }
            $have = $held[$key][1] ?? 0.0;
            if ($have >= $base - 0.0001 || \in_array(IngredientName::key($line->name), $unmeasured, true)) {
                ++$covered;

                continue;
            }
            $missing = self::amount($family, $base - $have);
            $items[] = [
                'name' => $line->name,
                'quantity' => $missing['quantity'],
                'unit' => $missing['unit'],
                'inFridge' => $have > 0 ? self::amount($family, $have) : null,
            ];
        }

        return ['items' => $items, 'covered' => $covered];
    }

    /**
     * @return array{quantity: float, unit: string}
     */
    private static function amount(string $family, float $base): array
    {
        [$quantity, $unit] = Unit::display($family, $base);

        return ['quantity' => $unit->readable($quantity), 'unit' => $unit->value];
    }

    /**
     * @param list<Line> $lines
     *
     * @return array<string, array{Line, float}> the first line of each key, and the total in its base unit
     */
    private static function sum(array $lines): array
    {
        $totals = [];
        foreach ($lines as $line) {
            $key = $line->key();
            $totals[$key] = [$totals[$key][0] ?? $line, ($totals[$key][1] ?? 0.0) + $line->base()];
        }

        return $totals;
    }
}
