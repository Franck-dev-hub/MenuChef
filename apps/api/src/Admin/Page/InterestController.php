<?php

declare(strict_types=1);

namespace App\Admin\Page;

use App\Audience\FeatureInterests;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InterestController extends AbstractController
{
    #[Route('/admin/interest', name: 'admin_interest', methods: ['GET'])]
    public function __invoke(FeatureInterests $interests): Response
    {
        return $this->render('admin/interest.html.twig', ['features' => $interests->summary()]);
    }
}
