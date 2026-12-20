<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * CSRF protection of the session cookie: a write must come from a page of this origin.
 * Browsers send Sec-Fetch-Site and Origin on every write; a client without them carries no cookie of ours.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 512)]
final class SameOriginGuard
{
    private const array SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || \in_array($request->getMethod(), self::SAFE_METHODS, true)) {
            return;
        }

        $site = $request->headers->get('Sec-Fetch-Site');
        $origin = $request->headers->get('Origin');
        $crossSite = null !== $site && !\in_array($site, ['same-origin', 'none'], true);
        $foreignOrigin = null !== $origin && $origin !== $request->getSchemeAndHttpHost();

        if ($crossSite || $foreignOrigin) {
            $event->setResponse(new JsonResponse(['error' => 'cross_origin_write'], Response::HTTP_FORBIDDEN));
        }
    }
}
