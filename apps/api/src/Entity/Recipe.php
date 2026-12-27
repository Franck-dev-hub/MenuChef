<?php

declare(strict_types=1);

namespace App\Entity;

use App\Kitchen\Unit;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Index(name: 'recipe_owner', columns: ['owner_id'])]
class Recipe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private string $name = '';

    #[ORM\Column]
    private int $servings = 1;

    /**
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $steps = [];

    /**
     * @var Collection<int, RecipeIngredient>
     */
    #[ORM\OneToMany(targetEntity: RecipeIngredient::class, mappedBy: 'recipe', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending])]
    private Collection $ingredients;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private User $owner,
    ) {
        $this->ingredients = new ArrayCollection();
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * @param list<string>                                             $steps
     * @param list<array{name: string, quantity: ?float, unit: ?Unit}> $ingredients
     */
    public function rewrite(string $name, int $servings, array $ingredients, array $steps): void
    {
        $this->name = $name;
        $this->servings = $servings;
        $this->steps = $steps;
        $this->ingredients->clear();
        foreach ($ingredients as $position => $ingredient) {
            $this->ingredients->add(new RecipeIngredient($this, $position, $ingredient['name'], $ingredient['quantity'], $ingredient['unit']));
        }
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOwner(): User
    {
        return $this->owner;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getServings(): int
    {
        return $this->servings;
    }

    /**
     * @return list<string>
     */
    public function getSteps(): array
    {
        return $this->steps;
    }

    /**
     * @return list<RecipeIngredient>
     */
    public function getIngredients(): array
    {
        return array_values($this->ingredients->toArray());
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
