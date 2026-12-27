<?php

declare(strict_types=1);

namespace App\Entity;

use App\Kitchen\Unit;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Index(name: 'fridge_item_owner', columns: ['owner_id'])]
class FridgeItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private User $owner,
        #[ORM\Column(length: 80)]
        private string $name,
        #[ORM\Column(nullable: true)]
        private ?float $quantity,
        #[ORM\Column(length: 8, nullable: true, enumType: Unit::class)]
        private ?Unit $unit,
    ) {
    }

    public function change(string $name, ?float $quantity, ?Unit $unit): void
    {
        $this->name = $name;
        $this->quantity = $quantity;
        $this->unit = $unit;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getQuantity(): ?float
    {
        return $this->quantity;
    }

    public function getUnit(): ?Unit
    {
        return $this->unit;
    }
}
