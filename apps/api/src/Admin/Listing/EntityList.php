<?php

declare(strict_types=1);

namespace App\Admin\Listing;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Finds the entities of a list, a page or all of them.
 */
final readonly class EntityList
{
    public function __construct(private Connection $connection, private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @template T of object
     *
     * @param ListQuery<T> $query
     *
     * @return ListPage<T>
     */
    public function page(ListQuery $query, int $size): ListPage
    {
        $total = $this->connection->fetchOne('SELECT COUNT(*)'.$query->source(), $query->parameters);
        $total = is_numeric($total) ? (int) $total : 0;
        $page = min($query->request->page, max(1, (int) ceil($total / $size)));
        $ids = $this->connection->fetchFirstColumn(\sprintf('%s LIMIT %d OFFSET %d', $query->ids(), $size, ($page - 1) * $size), $query->parameters);

        return new ListPage($query->request, $this->load($query->class, $ids), $total, $page, $size);
    }

    /**
     * Every match, whatever the page asked.
     *
     * @template T of object
     *
     * @param ListQuery<T> $query
     *
     * @return iterable<list<T>> batches, for the caller to clear the entity manager between two
     */
    public function batches(ListQuery $query, int $size): iterable
    {
        // The ids first: paging while rows come and go would skip some.
        foreach (array_chunk($this->connection->fetchFirstColumn($query->ids(), $query->parameters), max(1, $size)) as $ids) {
            yield $this->load($query->class, $ids);
        }
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     * @param list<mixed>     $ids
     *
     * @return list<T> in the order of the ids
     */
    private function load(string $class, array $ids): array
    {
        $found = [];
        foreach ($this->entityManager->getRepository($class)->findBy(['id' => $ids]) as $entity) {
            $key = $this->entityManager->getUnitOfWork()->getSingleIdentifierValue($entity);
            if (\is_int($key)) {
                $found[$key] = $entity;
            }
        }
        $items = [];
        foreach ($ids as $key) {
            if (\is_int($key) && isset($found[$key])) {
                $items[] = $found[$key];
            }
        }

        return $items;
    }
}
