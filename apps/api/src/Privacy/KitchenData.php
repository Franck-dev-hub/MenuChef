<?php

declare(strict_types=1);

namespace App\Privacy;

use App\Entity\FridgeItem;
use App\Entity\Recipe;
use App\Entity\User;
use App\Entity\WeekRecipe;
use App\Kitchen\KitchenJson;
use Doctrine\ORM\EntityManagerInterface;

final readonly class KitchenData implements PersonalData
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function key(): string
    {
        return 'kitchen';
    }

    public function export(User $user): array
    {
        return [
            'recipes' => array_map(KitchenJson::recipe(...), $this->entityManager->getRepository(Recipe::class)->findBy(['owner' => $user], ['id' => 'ASC'])),
            'week' => array_map(static fn (WeekRecipe $picked): array => ['recipe' => $picked->getRecipe()->getName(), 'servings' => $picked->getServings()], $this->entityManager->getRepository(WeekRecipe::class)->findBy(['owner' => $user])),
            'fridge' => array_map(KitchenJson::fridgeItem(...), $this->entityManager->getRepository(FridgeItem::class)->findBy(['owner' => $user], ['id' => 'ASC'])),
        ];
    }
}
