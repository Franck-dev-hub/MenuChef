<?php

declare(strict_types=1);

namespace App\Tests\Fixtures\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use Symfony\Component\Validator\Constraints as Assert;

// Loaded in the test environment only, to check the language of validation messages.
#[ApiResource(operations: [new Post(write: false)])]
final class ValidationProbe
{
    #[Assert\NotBlank]
    public string $name = '';

    #[Assert\Positive(message: 'validation_probe.servings.positive')]
    public int $servings = 0;
}
