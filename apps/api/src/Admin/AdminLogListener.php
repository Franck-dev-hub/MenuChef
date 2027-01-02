<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\AccountDevice;
use App\Entity\AdminLog;
use App\Entity\SecurityEvent;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\PersistentCollection;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

// Writes an AdminLog for each change flushed during a back-office request, and only then.
#[AsDoctrineListener(event: Events::onFlush)]
#[AsDoctrineListener(event: Events::postFlush)]
final class AdminLogListener
{
    // Their values never reach the log: only the fact that they changed.
    private const string SENSITIVE = '/password|secret|token|code|hash|stamp/i';

    /**
     * @var list<array{action: 'create'|'update'|'delete', entity: object, class: string, id: string, changes: array<string, array{mixed, mixed}|'hidden'>}>
     */
    private array $pending = [];

    public function __construct(
        private readonly RequestStack $requests,
        private readonly Security $security,
    ) {
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        if (null === $this->admin()) {
            return;
        }
        $entityManager = $args->getObjectManager();
        $unitOfWork = $entityManager->getUnitOfWork();
        $scheduled = [
            'create' => $unitOfWork->getScheduledEntityInsertions(),
            'update' => $unitOfWork->getScheduledEntityUpdates(),
            'delete' => $unitOfWork->getScheduledEntityDeletions(),
        ];
        foreach ($scheduled as $action => $entities) {
            foreach ($entities as $entity) {
                // A device signed out is logged by its action, under the name of its account.
                if ($entity instanceof AdminLog || $entity instanceof SecurityEvent || $entity instanceof AccountDevice) {
                    continue;
                }
                $this->pending[] = [
                    'action' => $action,
                    'entity' => $entity,
                    'class' => $entityManager->getClassMetadata($entity::class)->getName(),
                    // A deleted row loses its id once flushed: read it now.
                    'id' => 'delete' === $action ? self::id($entityManager, $entity) : '',
                    'changes' => 'delete' === $action ? [] : self::changes($unitOfWork->getEntityChangeSet($entity)),
                ];
            }
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        $admin = $this->admin();
        if ([] === $this->pending || null === $admin) {
            return;
        }
        $pending = $this->pending;
        $this->pending = [];
        $entityManager = $args->getObjectManager();
        foreach ($pending as $change) {
            $id = '' !== $change['id'] ? $change['id'] : self::id($entityManager, $change['entity']);
            $entityManager->persist(new AdminLog($admin, $change['action'], $change['class'], $id, $change['changes']));
        }
        $entityManager->flush();
        $entityManager->createQuery('DELETE FROM '.AdminLog::class.' l WHERE l.at < :limit')
            ->setParameter('limit', new \DateTimeImmutable(AdminLog::RETENTION))
            ->execute();
    }

    private function admin(): ?string
    {
        // Decoded as the router does: /%61dmin is /admin.
        $path = rawurldecode($this->requests->getMainRequest()?->getPathInfo() ?? '');

        return 1 === preg_match('#^/admin(/|$)#', $path) ? $this->security->getUser()?->getUserIdentifier() : null;
    }

    private static function id(EntityManagerInterface $entityManager, object $entity): string
    {
        $values = $entityManager->getClassMetadata($entity::class)->getIdentifierValues($entity);

        return implode('-', array_map(static fn (mixed $value): string => match (true) {
            \is_scalar($value) => (string) $value,
            $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
            // A row whose id is another entity, as TwoFactor and its account.
            \is_object($value) => self::id($entityManager, $value),
            default => get_debug_type($value),
        }, $values));
    }

    /**
     * @param array<string, array{mixed, mixed}|PersistentCollection<array-key, object>> $changeSet
     *
     * @return array<string, array{mixed, mixed}|'hidden'>
     */
    private static function changes(array $changeSet): array
    {
        $changes = [];
        foreach ($changeSet as $field => $change) {
            // A collection comes whole, not as a pair: its new count tells what changed.
            [$old, $new] = $change instanceof PersistentCollection ? [null, \count($change)] : $change;
            $changes[$field] = 1 === preg_match(self::SENSITIVE, $field) ? 'hidden' : [self::value($old), self::value($new)];
        }

        return $changes;
    }

    private static function value(mixed $value): mixed
    {
        return match (true) {
            null === $value, \is_scalar($value) => $value,
            $value instanceof \DateTimeInterface => $value->format(\DATE_ATOM),
            \is_array($value) => array_map(self::value(...), $value),
            // A related entity or an object: its type is enough to tell what changed.
            default => get_debug_type($value),
        };
    }
}
