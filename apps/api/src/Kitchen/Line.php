<?php

declare(strict_types=1);

namespace App\Kitchen;

// An amount of one ingredient, needed by the week or kept in the fridge.
final readonly class Line
{
    public function __construct(
        public string $name,
        public ?float $quantity,
        public ?Unit $unit,
    ) {
    }

    public function key(): string
    {
        return IngredientName::key($this->name).'|'.$this->family();
    }

    // Without a quantity, the line only asks whether the fridge holds the ingredient at all.
    public function family(): string
    {
        return null === $this->quantity ? 'any' : ($this->unit?->family() ?? 'piece');
    }

    public function base(): float
    {
        return null === $this->quantity ? 0.0 : ($this->unit ?? Unit::Piece)->toBase($this->quantity);
    }
}
