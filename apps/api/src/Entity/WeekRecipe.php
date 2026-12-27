<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

// A recipe picked for the week, with the servings to shop for.
#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'week_recipe_owner_recipe', columns: ['owner_id', 'recipe_id'])]
class WeekRecipe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private User $owner,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Recipe $recipe,
        #[ORM\Column]
        private int $servings,
    ) {
    }

    public function getRecipe(): Recipe
    {
        return $this->recipe;
    }

    public function getServings(): int
    {
        return $this->servings;
    }

    public function serve(int $servings): void
    {
        $this->servings = $servings;
    }
}
