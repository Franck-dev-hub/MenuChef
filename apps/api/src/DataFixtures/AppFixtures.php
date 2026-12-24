<?php

declare(strict_types=1);

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

// The project's own dev data. Loaded with --append: check what is there before adding it.
final class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
    }
}
