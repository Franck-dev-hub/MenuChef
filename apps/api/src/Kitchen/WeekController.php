<?php

declare(strict_types=1);

namespace App\Kitchen;

use App\Entity\Recipe;
use App\Entity\User;
use App\Entity\WeekRecipe;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/week')]
#[IsGranted('IS_AUTHENTICATED')]
final readonly class WeekController
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    #[Route('', name: 'week_list', methods: ['GET'])]
    public function list(#[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(array_map(static fn (WeekRecipe $picked): array => [
            'recipe' => KitchenJson::summary($picked->getRecipe()),
            'servings' => $picked->getServings(),
        ], $this->week($user)));
    }

    #[Route('/{recipe<\d+>}', name: 'week_pick', methods: ['PUT'])]
    public function pick(#[CurrentUser] User $user, int $recipe, Request $request): JsonResponse
    {
        $owned = $this->entityManager->getRepository(Recipe::class)->findOneBy(['id' => $recipe, 'owner' => $user]);
        if (null === $owned) {
            return new JsonResponse(['error' => 'not_found'], Response::HTTP_NOT_FOUND);
        }
        $servings = KitchenInput::servings(KitchenInput::body($request)['servings'] ?? null);
        if (null === $servings) {
            return new JsonResponse(['errors' => ['servings' => 'invalid']], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $picked = $this->entityManager->getRepository(WeekRecipe::class)->findOneBy(['owner' => $user, 'recipe' => $owned]);
        null === $picked ? $this->entityManager->persist(new WeekRecipe($user, $owned, $servings)) : $picked->serve($servings);
        $this->entityManager->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/{recipe<\d+>}', name: 'week_drop', methods: ['DELETE'])]
    public function drop(#[CurrentUser] User $user, int $recipe): JsonResponse
    {
        foreach ($this->week($user) as $picked) {
            if ($picked->getRecipe()->getId() === $recipe) {
                $this->entityManager->remove($picked);
                $this->entityManager->flush();
            }
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @return list<WeekRecipe>
     */
    public function week(User $user): array
    {
        return $this->entityManager->getRepository(WeekRecipe::class)->findBy(['owner' => $user], ['id' => 'ASC']);
    }
}
