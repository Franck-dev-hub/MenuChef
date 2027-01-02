<?php

declare(strict_types=1);

namespace App\Kitchen;

enum Unit: string
{
    case Gram = 'g';
    case Kilogram = 'kg';
    case Millilitre = 'ml';
    case Centilitre = 'cl';
    case Litre = 'l';
    case Piece = 'piece';
    case Tablespoon = 'tbsp';
    case Teaspoon = 'tsp';
    case Bunch = 'bunch';
    case Pinch = 'pinch';

    // Quantities of one family add up once in its base unit: 1 kg and 200 g make 1.2 kg.
    public function family(): string
    {
        return match ($this) {
            self::Gram, self::Kilogram => 'mass',
            self::Millilitre, self::Centilitre, self::Litre, self::Tablespoon, self::Teaspoon => 'volume',
            default => $this->value,
        };
    }

    public function toBase(float $quantity): float
    {
        return $quantity * match ($this) {
            self::Kilogram, self::Litre => 1000,
            // The measuring spoons of recipes, as the metric cooking standard sets them.
            self::Tablespoon => 15,
            self::Centilitre => 10,
            self::Teaspoon => 5,
            default => 1,
        };
    }

    // A cook reads whole grams, quarter spoons and half eggs: the screen rounds the same way, in apps/frontend/src/app/core/kitchen/kitchen.ts.
    public function readable(float $quantity): float
    {
        return match ($this) {
            self::Gram, self::Millilitre => $quantity < 100 ? max(1.0, round($quantity)) : round($quantity / 5) * 5,
            self::Kilogram, self::Centilitre, self::Litre => round($quantity, 2),
            self::Tablespoon, self::Teaspoon => max(0.25, round($quantity * 4) / 4),
            self::Pinch => ceil($quantity),
            self::Piece, self::Bunch => max(0.5, round($quantity * 2) / 2),
        };
    }

    /**
     * @return array{float, self} the quantity in the clearest unit of the family
     */
    public static function display(string $family, float $base): array
    {
        return match ($family) {
            'mass' => $base >= 1000 ? [$base / 1000, self::Kilogram] : [$base, self::Gram],
            'volume' => $base >= 1000 ? [$base / 1000, self::Litre] : [$base, self::Millilitre],
            default => [$base, self::from($family)],
        };
    }
}
