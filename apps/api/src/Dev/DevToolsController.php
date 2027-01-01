<?php

declare(strict_types=1);

namespace App\Dev;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

// What the environment toolbar shows in dev. The route exists in no other environment.
final readonly class DevToolsController
{
    /**
     * @param iterable<DevLink>     $links
     * @param iterable<DevAccounts> $accounts
     */
    public function __construct(
        private GitCheckout $git,
        #[AutowireIterator(DevLink::TAG)] private iterable $links,
        #[AutowireIterator(DevAccounts::TAG)] private iterable $accounts,
    ) {
    }

    #[Route('/api/_dev/tools', name: 'dev_tools', methods: ['GET'], env: 'dev')]
    public function __invoke(): JsonResponse
    {
        $links = [];
        foreach ($this->links as $link) {
            $links[] = ['label' => $link->label(), 'path' => $link->path(), 'icon' => $link->icon()->value];
        }
        usort($links, static fn (array $a, array $b): int => strcasecmp($a['label'], $b['label']));

        $accounts = [];
        foreach ($this->accounts as $source) {
            $accounts = [...$accounts, ...$source->all()];
        }

        return new JsonResponse(['branch' => $this->git->branch(), 'commit' => $this->git->commit(), 'links' => $links, 'accounts' => $accounts]);
    }
}
