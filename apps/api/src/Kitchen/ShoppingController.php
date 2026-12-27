<?php

declare(strict_types=1);

namespace App\Kitchen;

use App\Entity\FridgeItem;
use App\Entity\User;
use App\Entity\WeekRecipe;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/shopping')]
#[IsGranted('IS_AUTHENTICATED')]
final readonly class ShoppingController
{
    public function __construct(private EntityManagerInterface $entityManager, private Fridge $fridge)
    {
    }

    #[Route('', name: 'shopping_list', methods: ['GET'])]
    public function list(#[CurrentUser] User $user): JsonResponse
    {
        $week = $this->entityManager->getRepository(WeekRecipe::class)->findBy(['owner' => $user]);
        $stock = array_map(static fn (FridgeItem $item): Line => new Line($item->getName(), $item->getQuantity(), $item->getUnit()), $this->fridge->items($user));

        return new JsonResponse(['recipes' => \count($week)] + ShoppingList::compute(ShoppingList::needs($week), $stock));
    }

    // A bought line goes to the fridge, so it leaves the list on the next read.
    #[Route('/bought', name: 'shopping_bought', methods: ['POST'])]
    public function bought(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        [$line, $error] = KitchenInput::line(KitchenInput::body($request));
        if (null === $line) {
            return new JsonResponse(['errors' => ['item' => $error]], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->fridge->store($user, $line);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
