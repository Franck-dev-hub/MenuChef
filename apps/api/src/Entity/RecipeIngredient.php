<?php

declare(strict_types=1);

namespace App\Entity;

use App\Kitchen\Unit;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class RecipeIngredient
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'ingredients')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Recipe $recipe,
        #[ORM\Column]
        private int $position,
        #[ORM\Column(length: 80)]
        private string $name,
        // Null for "salt, to taste": bought only when the fridge has none.
        #[ORM\Column(nullable: true)]
        private ?float $quantity,
        #[ORM\Column(length: 8, nullable: true, enumType: Unit::class)]
        private ?Unit $unit,
    ) {
    }

    public function getRecipe(): Recipe
    {
        return $this->recipe;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getQuantity(): ?float
    {
        return $this->quantity;
    }

    public function getUnit(): ?Unit
    {
        return $this->unit;
    }
}
