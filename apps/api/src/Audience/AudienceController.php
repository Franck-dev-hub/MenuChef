<?php

declare(strict_types=1);

namespace App\Audience;

use App\Entity\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// What the question on a feature not built yet reports, with its page: a view, then an answer or its undo.
#[Route('/api/audience/features/{feature}', requirements: ['feature' => '[A-Za-z0-9_-]{1,60}'])]
#[IsGranted('IS_AUTHENTICATED')]
final readonly class AudienceController
{
    public function __construct(private FeatureInterests $interests)
    {
    }

    #[Route('/view', name: 'audience_view', methods: ['POST'])]
    public function view(#[CurrentUser] User $user, string $feature, Request $request): JsonResponse
    {
        $page = self::page($request);

        return null === $page
            ? new JsonResponse(['error' => 'invalid_page'], Response::HTTP_BAD_REQUEST)
            : new JsonResponse(['answered' => $this->interests->view($user, $feature, $page)]);
    }

    #[Route('/answer', name: 'audience_answer', methods: ['POST'])]
    public function answer(#[CurrentUser] User $user, string $feature, Request $request): JsonResponse
    {
        $page = self::page($request);
        $interested = self::body($request)['interested'] ?? null;
        if (null === $page || !\is_bool($interested)) {
            return new JsonResponse(['error' => 'invalid_answer'], Response::HTTP_BAD_REQUEST);
        }

        return $this->interests->answer($user, $feature, $page, $interested)
            ? new JsonResponse(null, Response::HTTP_NO_CONTENT)
            : new JsonResponse(['error' => 'never_viewed'], Response::HTTP_NOT_FOUND);
    }

    #[Route('/answer', name: 'audience_undo', methods: ['DELETE'])]
    public function undo(#[CurrentUser] User $user, string $feature): JsonResponse
    {
        $this->interests->undo($user, $feature);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    // A route pattern, such as "/recipes/:id".
    private static function page(Request $request): ?string
    {
        $page = self::body($request)['page'] ?? null;

        return \is_string($page) && 1 === preg_match('#^/[\w:/.-]{0,119}$#D', $page) ? $page : null;
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function body(Request $request): array
    {
        $body = json_decode($request->getContent(), true);

        return \is_array($body) ? $body : [];
    }
}
