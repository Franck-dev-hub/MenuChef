<?php

declare(strict_types=1);

namespace App\Kitchen;

final class IngredientName
{
    // "Lait de coco " and "lait  de Coco" are one line of the shopping list.
    public static function key(string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
    }
}
