<?php

declare(strict_types=1);

namespace App\Kitchen;

use App\Entity\FridgeItem;
use App\Entity\Recipe;
use App\Entity\RecipeIngredient;

// The JSON shapes the web app reads.
final class KitchenJson
{
    /**
     * @return array{id: ?int, name: string, servings: int, ingredientCount: int}
     */
    public static function summary(Recipe $recipe): array
    {
        return [
            'id' => $recipe->getId(),
            'name' => $recipe->getName(),
            'servings' => $recipe->getServings(),
            'ingredientCount' => \count($recipe->getIngredients()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function recipe(Recipe $recipe): array
    {
        return self::summary($recipe) + [
            'ingredients' => array_map(static fn (RecipeIngredient $ingredient): array => [
                'name' => $ingredient->getName(),
                'quantity' => $ingredient->getQuantity(),
                'unit' => $ingredient->getUnit()?->value,
            ], $recipe->getIngredients()),
            'steps' => $recipe->getSteps(),
        ];
    }

    /**
     * @return array{id: ?int, name: string, quantity: ?float, unit: ?string}
     */
    public static function fridgeItem(FridgeItem $item): array
    {
        return [
            'id' => $item->getId(),
            'name' => $item->getName(),
            'quantity' => $item->getQuantity(),
            'unit' => $item->getUnit()?->value,
        ];
    }
}
