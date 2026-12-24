<?php

declare(strict_types=1);

namespace App\Privacy;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Runs the account purge once a day, after the first /api/auth/me answer of the day is sent:
 * the stack has no scheduler, and no visitor waits for it.
 */
#[AsEventListener(event: KernelEvents::TERMINATE)]
final readonly class PurgeTrigger
{
    public function __construct(
        private AccountPurge $purge,
        private CacheItemPoolInterface $cache,
    ) {
    }

    public function __invoke(TerminateEvent $event): void
    {
        if (!$event->isMainRequest() || 'auth_me' !== $event->getRequest()->attributes->get('_route')) {
            return;
        }
        $item = $this->cache->getItem('account_purge.'.date('Ymd'));
        if ($item->isHit()) {
            return;
        }
        $this->cache->save($item->set(true)->expiresAfter(86400));
        $this->purge->run();
    }
}
