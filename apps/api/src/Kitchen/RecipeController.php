<?php

declare(strict_types=1);

namespace App\Kitchen;

use App\Entity\Recipe;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/recipes')]
#[IsGranted('IS_AUTHENTICATED')]
final readonly class RecipeController
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    #[Route('', name: 'recipe_list', methods: ['GET'])]
    public function list(#[CurrentUser] User $user): JsonResponse
    {
        $recipes = $this->entityManager->getRepository(Recipe::class)->findBy(['owner' => $user], ['name' => 'ASC']);

        return new JsonResponse(array_map(KitchenJson::summary(...), $recipes));
    }

    #[Route('', name: 'recipe_create', methods: ['POST'])]
    public function create(#[CurrentUser] User $user, Request $request): JsonResponse
    {
        return $this->write(new Recipe($user), $request, Response::HTTP_CREATED);
    }

    #[Route('/{id<\d+>}', name: 'recipe_show', methods: ['GET'])]
    public function show(#[CurrentUser] User $user, int $id): JsonResponse
    {
        $recipe = $this->owned($user, $id);

        return $recipe instanceof Recipe ? new JsonResponse(KitchenJson::recipe($recipe)) : self::notFound();
    }

    #[Route('/{id<\d+>}', name: 'recipe_update', methods: ['PUT'])]
    public function update(#[CurrentUser] User $user, int $id, Request $request): JsonResponse
    {
        $recipe = $this->owned($user, $id);

        return $recipe instanceof Recipe ? $this->write($recipe, $request, Response::HTTP_OK) : self::notFound();
    }

    #[Route('/{id<\d+>}', name: 'recipe_delete', methods: ['DELETE'])]
    public function delete(#[CurrentUser] User $user, int $id): JsonResponse
    {
        $recipe = $this->owned($user, $id);
        if (!$recipe instanceof Recipe) {
            return self::notFound();
        }
        $this->entityManager->remove($recipe);
        $this->entityManager->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    // Another account's recipe answers 404, as a missing one: its id reveals nothing.
    public function owned(User $user, int $id): ?Recipe
    {
        return $this->entityManager->getRepository(Recipe::class)->findOneBy(['id' => $id, 'owner' => $user]);
    }

    private function write(Recipe $recipe, Request $request, int $status): JsonResponse
    {
        [$data, $errors] = KitchenInput::recipe(KitchenInput::body($request));
        if (null === $data) {
            return new JsonResponse(['errors' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $recipe->rewrite($data['name'], $data['servings'], $data['ingredients'], $data['steps']);
        $this->entityManager->persist($recipe);
        $this->entityManager->flush();

        return new JsonResponse(KitchenJson::recipe($recipe), $status);
    }

    private static function notFound(): JsonResponse
    {
        return new JsonResponse(['error' => 'not_found'], Response::HTTP_NOT_FOUND);
    }
}
