<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// One change made in the back office. The admin is kept as an email: deleting the account keeps the log.
#[ORM\Entity]
#[ORM\Table(name: 'admin_log')]
#[ORM\Index(name: 'idx_admin_log_at', columns: ['at'])]
class AdminLog
{
    // A year answers who changed what, and an admin's email is personal data: the CNIL advises 6 months to a year.
    public const string RETENTION = '-1 year';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $at;

    /**
     * @param 'create'|'update'|'delete'|'export'|'retry'|'rebuild' $action
     * @param array<string, array{mixed, mixed}|'hidden'>           $changes old and new value of each field
     */
    public function __construct(
        #[ORM\Column(length: 180)]
        private string $admin,
        #[ORM\Column(length: 10)]
        private string $action,
        #[ORM\Column(length: 255)]
        private string $entity,
        #[ORM\Column(length: 64)]
        private string $entityId,
        #[ORM\Column(type: Types::JSON)]
        private array $changes,
    ) {
        $this->at = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAt(): \DateTimeImmutable
    {
        return $this->at;
    }

    public function getAdmin(): string
    {
        return $this->admin;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getEntity(): string
    {
        return $this->entity;
    }

    public function getEntityId(): string
    {
        return $this->entityId;
    }

    /**
     * @return array<string, array{mixed, mixed}|'hidden'>
     */
    public function getChanges(): array
    {
        return $this->changes;
    }
}
