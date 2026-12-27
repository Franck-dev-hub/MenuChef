<?php

declare(strict_types=1);

namespace App\Admin\Page;

use App\Admin\Account\Accounts;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The accounts the quick jump offers. Its pages come from the menu, already in the browser.
 */
final class JumpController extends AbstractController
{
    private const int SHOWN = 6;

    // "q", as the lists: the access log hides that parameter.
    #[Route('/admin/jump', name: 'admin_jump', methods: ['GET'])]
    public function __invoke(Request $request, Accounts $accounts): JsonResponse
    {
        if ('' === trim($request->query->getString('q'))) {
            return new JsonResponse([]);
        }
        $found = [];
        foreach (\array_slice($accounts->page($request)->items, 0, self::SHOWN) as $account) {
            $found[] = [
                'label' => $account->user->getUsername(),
                'detail' => $account->user->getEmail(),
                'url' => $this->generateUrl('admin_user_show', ['id' => $account->user->getId()]),
            ];
        }

        return new JsonResponse($found);
    }
}
