<?php

declare(strict_types=1);

namespace App\Admin;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Mailer\Event\SentMessageEvent;

/** Keeps the time of the last mail the transport took, for the Health page. */
#[AsEventListener(SentMessageEvent::class)]
final readonly class LastMailRecorder
{
    public function __construct(private CacheItemPoolInterface $cache)
    {
    }

    public function __invoke(): void
    {
        $item = $this->cache->getItem(Health::LAST_MAIL);
        $this->cache->save($item->set((new \DateTimeImmutable())->format('d/m/Y H:i')));
    }
}
