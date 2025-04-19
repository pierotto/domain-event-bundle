<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\Fixtures\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Pierotto\DomainEventBundle\Domain\Aggregate\AggregateRoot;
use Pierotto\DomainEventBundle\Domain\Aggregate\AggregateRootInterface;
use Pierotto\DomainEventBundle\Tests\Event\ProductCreatedEvent;
use Pierotto\DomainEventBundle\Tests\Event\ProductNameChangedEvent;
use Pierotto\DomainEventBundle\Tests\Event\ProductRemovedEvent;
use Pierotto\DomainEventBundle\Tests\Event\ProductUpdatedEvent;
use Pierotto\DomainEventBundle\Tests\Fixtures\Model\EntityWithIdInterface;

#[ORM\Entity]
class Product implements EntityWithIdInterface, AggregateRootInterface
{
    use AggregateRoot;

    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private int $id;

    #[ORM\Column(type: 'string')]
    private string $name;

    /**
     * @var Collection<array-key, Price>
     */
    #[ORM\OneToMany(targetEntity: Price::class, mappedBy: 'product', cascade: ['persist'], orphanRemoval: true)]
    private Collection $prices;

    public function __construct()
    {
        $this->prices = new ArrayCollection();
    }

    public function getObjectId(): string|int|\Stringable|null
    {
        return $this->id;
    }

    public function callPostPersistEvents(): void
    {
        $this->raise($this, new ProductCreatedEvent());
    }

    public function callPostUpdateEvents(): void
    {
        $this->raise($this, new ProductUpdatedEvent());
    }

    public function callPostRemoveEvents(): void
    {
        $this->raise($this, new ProductRemovedEvent());
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
        $this->raise($this, new ProductNameChangedEvent());
    }

    public function addPrice(Price $price): void
    {
        if (!$this->prices->contains($price)) {
            $this->prices->add($price);
            $price->setProduct($this);
        }
    }

    /**
     * @return Collection<array-key, Price>
     */
    public function getPrices(): Collection
    {
        return $this->prices;
    }
}
