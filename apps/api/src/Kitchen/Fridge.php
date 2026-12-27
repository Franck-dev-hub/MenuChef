<?php

declare(strict_types=1);

namespace App\Kitchen;

use App\Entity\FridgeItem;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final readonly class Fridge
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @return list<FridgeItem>
     */
    public function items(User $owner): array
    {
        return $this->entityManager->getRepository(FridgeItem::class)->findBy(['owner' => $owner], ['name' => 'ASC']);
    }

    // An ingredient already there in the same unit grows, so a purchase does not add a second row.
    public function store(User $owner, Line $line): FridgeItem
    {
        foreach ($this->items($owner) as $item) {
            if (IngredientName::key($item->getName()) === IngredientName::key($line->name) && $item->getUnit() === $line->unit
                && (null === $item->getQuantity()) === (null === $line->quantity)) {
                $item->change($item->getName(), null === $line->quantity ? null : (float) $item->getQuantity() + $line->quantity, $item->getUnit());
                $this->entityManager->flush();

                return $item;
            }
        }
        $item = new FridgeItem($owner, $line->name, $line->quantity, $line->unit);
        $this->entityManager->persist($item);
        $this->entityManager->flush();

        return $item;
    }
}
