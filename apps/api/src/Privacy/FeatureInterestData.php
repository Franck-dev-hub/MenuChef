<?php

declare(strict_types=1);

namespace App\Privacy;

use App\Entity\FeatureInterest;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final readonly class FeatureInterestData implements PersonalData
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function key(): string
    {
        return 'featureInterests';
    }

    public function export(User $user): array
    {
        return array_map(static fn (FeatureInterest $interest): array => [
            'feature' => $interest->getFeature(),
            'page' => $interest->getPage(),
            'views' => $interest->getViews(),
            'interested' => $interest->isInterested(),
            'answeredAt' => $interest->getAnsweredAt()?->format(\DATE_ATOM),
        ], $this->entityManager->getRepository(FeatureInterest::class)->findBy(['user' => $user], ['feature' => 'ASC', 'page' => 'ASC']));
    }
}
