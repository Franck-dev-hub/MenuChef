<?php

declare(strict_types=1);

namespace App\Admin;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

// A page of the back office that is refused or missing shows the web app's own page for it, not Symfony's.
#[AsEventListener]
final class AppErrorPages
{
    private const array PAGES = [401 => '/login', 403 => '/error/403', 404 => '/error/404'];

    public function __invoke(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $response = $event->getResponse();
        $page = self::PAGES[$response->getStatusCode()] ?? null;
        if (null === $page || !$event->isMainRequest() || 1 !== preg_match('#^/admin(/|$)#', $request->getPathInfo())
            || !\in_array('text/html', $request->getAcceptableContentTypes(), true)) {
            return;
        }

        // Not a redirect: the status stays true, for the access log and for whatever is not a browser.
        $response->headers->set('Content-Type', 'text/html; charset=UTF-8');
        $response->setContent('<!DOCTYPE html><html lang="en"><head><meta http-equiv="refresh" content="0;url='.$page.'"><title>'.$response->getStatusCode().'</title></head></html>');
    }
}
