<?php

declare(strict_types=1);

namespace App\Admin\Page;

use App\Admin\Search\SearchIndexes;
use App\Entity\AdminLog;
use Doctrine\ORM\EntityManagerInterface;
use Meilisearch\Exceptions\ExceptionInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SearchController extends AbstractController
{
    public function __construct(private readonly SearchIndexes $indexes)
    {
    }

    #[Route('/admin/search', name: 'admin_search', methods: ['GET'])]
    public function search(Request $request): Response
    {
        $asked = $request->query->all()['q'] ?? '';
        $words = \is_string($asked) ? trim($asked) : '';
        try {
            $found = '' === $words ? [] : $this->indexes->search($words);
        } catch (ExceptionInterface) {
            $found = null;
        }

        return $this->render('admin/search.html.twig', ['words' => $words, 'found' => $found]);
    }

    #[Route('/admin/indexes', name: 'admin_indexes', methods: ['GET'])]
    public function indexes(): Response
    {
        try {
            $states = $this->indexes->states();
        } catch (ExceptionInterface) {
            $states = null;
        }

        return $this->render('admin/indexes.html.twig', ['states' => $states]);
    }

    #[Route('/admin/indexes/{uid<[\w-]+>}/rebuild', name: 'admin_indexes_rebuild', methods: ['POST'])]
    public function rebuild(string $uid, EntityManagerInterface $entityManager): RedirectResponse
    {
        $index = $this->indexes->get($uid) ?? throw $this->createNotFoundException();
        try {
            $this->indexes->rebuild($index);
        } catch (ExceptionInterface) {
            $this->addFlash('danger', 'Meilisearch does not answer.');

            return $this->redirectToRoute('admin_indexes');
        }
        // No row changes, so the log listener sees nothing: the rebuild writes its own line.
        $entityManager->persist(new AdminLog((string) $this->getUser()?->getUserIdentifier(), 'rebuild', 'search index', $uid, []));
        $entityManager->flush();
        $this->addFlash('success', $index->label().': rebuild started.');

        return $this->redirectToRoute('admin_indexes');
    }
}
