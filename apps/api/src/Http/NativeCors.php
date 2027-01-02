<?php

declare(strict_types=1);

namespace App\Http;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Lets the desktop and Android builds call the API from their own origin.
 * No credentials are allowed: they send a bearer token, so a cookie of ours never crosses origins.
 */
final readonly class NativeCors
{
    /**
     * @param list<string> $origins
     */
    public function __construct(
        #[Autowire(param: 'app.native_origins')]
        private array $origins,
    ) {
    }

    // Before the firewall and the same-origin guard: a preflight carries no token to check.
    #[AsEventListener(event: KernelEvents::REQUEST, priority: 1024)]
    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$request->isMethod('OPTIONS') || !$this->allowed($request)
            || !$request->headers->has('Access-Control-Request-Method')) {
            return;
        }

        $event->setResponse(new Response(null, Response::HTTP_NO_CONTENT, [
            'Access-Control-Allow-Methods' => 'GET, POST, PUT, PATCH, DELETE',
            // X-Preprod-Auth: the entry password of the preprod, checked and removed by its Caddy.
            'Access-Control-Allow-Headers' => 'Authorization, Content-Type, Accept, Accept-Language, X-Preprod-Auth',
            'Access-Control-Max-Age' => '3600',
        ]));
    }

    #[AsEventListener(event: KernelEvents::RESPONSE)]
    public function onResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $response = $event->getResponse();
        $response->setVary('Origin', false);
        if ($this->allowed($request)) {
            $response->headers->set('Access-Control-Allow-Origin', (string) $request->headers->get('Origin'));
        }
    }

    private function allowed(Request $request): bool
    {
        return \in_array($request->headers->get('Origin'), $this->origins, true);
    }
}
