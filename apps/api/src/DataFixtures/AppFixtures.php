<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\FridgeItem;
use App\Entity\Recipe;
use App\Entity\User;
use App\Entity\WeekRecipe;
use App\Kitchen\Unit;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

// The project's own dev data. Loaded with --append: check what is there before adding it.
final class AppFixtures extends Fixture implements DependentFixtureInterface
{
    private const array RECIPES = [
        ['Curry de pois chiches', 4, [
            ['Pois chiches cuits', 400, Unit::Gram], ['Lait de coco', 400, Unit::Millilitre], ['Oignon jaune', 1, Unit::Piece],
            ['Pâte de curry', 2, Unit::Tablespoon], ['Épinards frais', 200, Unit::Gram], ['Coriandre fraîche', 1, Unit::Bunch],
        ], ["Faire revenir l'oignon émincé 5 minutes.", 'Ajouter la pâte de curry, puis le lait de coco.', 'Ajouter les pois chiches et les épinards, cuire 10 minutes.']],
        ['Ratatouille du marché', 6, [
            ['Courgettes', 1, Unit::Kilogram], ['Aubergines', 2, Unit::Piece], ['Poivrons rouges', 3, Unit::Piece],
            ['Tomates', 6, Unit::Piece], ['Oignon jaune', 2, Unit::Piece], ["Huile d'olive", 4, Unit::Tablespoon], ['Sel', null, null],
        ], ['Couper les légumes en dés.', 'Les faire revenir séparément, puis mijoter ensemble 40 minutes.']],
        ['Pâtes au pesto', 2, [
            ['Pâtes', 200, Unit::Gram], ['Basilic', 1, Unit::Bunch], ['Parmesan', 50, Unit::Gram], ['Pignons de pin', 30, Unit::Gram],
        ], ['Cuire les pâtes.', 'Mixer basilic, parmesan et pignons avec un filet d’huile.', 'Mélanger.']],
        ['Quiche lorraine', 6, [
            ['Pâte brisée', 1, Unit::Piece], ['Lardons', 200, Unit::Gram], ['Œufs', 3, Unit::Piece],
            ['Crème fraîche', 20, Unit::Centilitre], ['Lait', 20, Unit::Centilitre], ['Muscade', 1, Unit::Pinch],
        ], ['Faire dorer les lardons.', 'Battre œufs, crème et lait, ajouter la muscade.', 'Garnir la pâte et cuire 35 minutes à 180 °C.']],
        ['Soupe de lentilles corail', 4, [
            ['Lentilles corail', 250, Unit::Gram], ['Carottes', 2, Unit::Piece], ['Oignon jaune', 1, Unit::Piece],
            ['Bouillon de légumes', 1, Unit::Litre], ['Cumin', 1, Unit::Teaspoon], ['Poivre', null, null],
        ], ["Faire revenir l'oignon et les carottes.", 'Ajouter lentilles, cumin et bouillon, cuire 20 minutes.', 'Mixer.']],
    ];

    private const array FRIDGE = [
        ['Pois chiches cuits', 600, Unit::Gram], ['Oignon jaune', 3, Unit::Piece], ['Pâte de curry', 6, Unit::Tablespoon], ['Épinards frais', 150, Unit::Gram],
        ['Lait', 1, Unit::Litre], ['Œufs', 6, Unit::Piece], ['Crème fraîche', 20, Unit::Centilitre], ['Sel', null, null],
    ];

    public function load(ObjectManager $manager): void
    {
        $user = $manager->getRepository(User::class)->findOneBy(['email' => 'user@menuchef.test']);
        if (!$user instanceof User || [] !== $manager->getRepository(Recipe::class)->findBy(['owner' => $user], limit: 1)) {
            return;
        }

        foreach (self::RECIPES as $index => [$name, $servings, $ingredients, $steps]) {
            $recipe = new Recipe($user);
            $recipe->rewrite($name, $servings, array_values(array_map(static fn (array $row): array => ['name' => $row[0], 'quantity' => null === $row[1] ? null : (float) $row[1], 'unit' => $row[2]], $ingredients)), $steps);
            $manager->persist($recipe);
            if ($index < 2) {
                $manager->persist(new WeekRecipe($user, $recipe, $servings));
            }
        }
        foreach (self::FRIDGE as [$name, $quantity, $unit]) {
            $manager->persist(new FridgeItem($user, $name, null === $quantity ? null : (float) $quantity, $unit));
        }
        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [DevAccountsFixtures::class];
    }
}
