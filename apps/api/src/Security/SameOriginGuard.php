<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * CSRF protection of the session cookie: a write must come from a page of this origin.
 * Browsers send Sec-Fetch-Site and Origin on every write; a client without them carries no cookie of ours.
 * A native build is let through: a Lax cookie never rides a cross-site write, so it only has its token.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 512)]
final readonly class SameOriginGuard
{
    private const array SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    /**
     * @param list<string> $nativeOrigins
     */
    public function __construct(
        #[Autowire(param: 'app.native_origins')]
        private array $nativeOrigins,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || \in_array($request->getMethod(), self::SAFE_METHODS, true)
            || \in_array($request->headers->get('Origin'), $this->nativeOrigins, true)) {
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
