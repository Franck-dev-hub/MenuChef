<?php

declare(strict_types=1);

namespace App\Kitchen;

use App\Entity\FridgeItem;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/fridge')]
#[IsGranted('IS_AUTHENTICATED')]
final readonly class FridgeController
{
    public function __construct(private EntityManagerInterface $entityManager, private Fridge $fridge)
    {
    }

    #[Route('', name: 'fridge_list', methods: ['GET'])]
    public function list(#[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(array_map(KitchenJson::fridgeItem(...), $this->fridge->items($user)));
    }

    #[Route('', name: 'fridge_add', methods: ['POST'])]
    public function add(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        [$line, $error] = KitchenInput::line(KitchenInput::body($request));

        return null === $line
            ? new JsonResponse(['errors' => ['item' => $error]], Response::HTTP_UNPROCESSABLE_ENTITY)
            : new JsonResponse(KitchenJson::fridgeItem($this->fridge->store($user, $line)), Response::HTTP_CREATED);
    }

    #[Route('/{id<\d+>}', name: 'fridge_update', methods: ['PUT'])]
    public function update(#[CurrentUser] User $user, int $id, Request $request): JsonResponse
    {
        $item = $this->owned($user, $id);
        if (!$item instanceof FridgeItem) {
            return new JsonResponse(['error' => 'not_found'], Response::HTTP_NOT_FOUND);
        }
        [$line, $error] = KitchenInput::line(KitchenInput::body($request));
        if (null === $line) {
            return new JsonResponse(['errors' => ['item' => $error]], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $item->change($line->name, $line->quantity, $line->unit);
        $this->entityManager->flush();

        return new JsonResponse(KitchenJson::fridgeItem($item));
    }

    #[Route('/{id<\d+>}', name: 'fridge_remove', methods: ['DELETE'])]
    public function remove(#[CurrentUser] User $user, int $id): JsonResponse
    {
        $item = $this->owned($user, $id);
        if (!$item instanceof FridgeItem) {
            return new JsonResponse(['error' => 'not_found'], Response::HTTP_NOT_FOUND);
        }
        $this->entityManager->remove($item);
        $this->entityManager->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function owned(User $user, int $id): ?FridgeItem
    {
        return $this->entityManager->getRepository(FridgeItem::class)->findOneBy(['id' => $id, 'owner' => $user]);
    }
}
