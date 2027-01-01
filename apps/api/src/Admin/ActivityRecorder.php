<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\AccountActivity;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Marks the day an account opens the app, which asks /api/auth/me first, logged in by password,
 * cookie or app token alike. A cache key per account and day keeps it to one write a day.
 */
#[AsEventListener(event: KernelEvents::RESPONSE)]
final readonly class ActivityRecorder
{
    public function __construct(
        private Security $security,
        private Connection $connection,
        private CacheItemPoolInterface $cache,
    ) {
    }

    public function __invoke(ResponseEvent $event): void
    {
        // Only where the controller already read the account: reading it on any request starts the lazy
        // firewall, whose session then keeps an account that a change of email or password signed out.
        $request = $event->getRequest();
        if (!$event->isMainRequest() || 'auth_me' !== $request->attributes->get('_route') || !$event->getResponse()->isSuccessful()) {
            return;
        }
        $user = $this->security->getUser();
        if (!$user instanceof User || null === $user->getId()) {
            return;
        }
        $now = new \DateTimeImmutable();
        $item = $this->cache->getItem('admin.activity.'.$user->getId().'.'.$now->format('Ymd'));
        if ($item->isHit()) {
            return;
        }
        $this->connection->executeStatement(
            'INSERT INTO account_activity (day, user_id, first_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE first_at = first_at',
            [$now->format('Y-m-d'), $user->getId(), $now->format('Y-m-d H:i:s')],
        );
        // Once a day at most, with the first write of the day.
        $this->connection->executeStatement('DELETE FROM account_activity WHERE day < ?', [(new \DateTimeImmutable(AccountActivity::RETENTION))->format('Y-m-d')]);
        $this->cache->save($item->set(true)->expiresAfter(86400));
    }
}
