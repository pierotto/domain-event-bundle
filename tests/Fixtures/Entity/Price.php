<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;
use Pierotto\DomainEventBundle\Domain\Aggregate\AggregateRoot;
use Pierotto\DomainEventBundle\Domain\Aggregate\AggregateRootInterface;
use Pierotto\DomainEventBundle\Tests\Event\ProductPriceCreatedEvent;
use Pierotto\DomainEventBundle\Tests\Fixtures\Model\EntityWithIdInterface;

#[ORM\Entity]
class Price implements EntityWithIdInterface, AggregateRootInterface
{
    use AggregateRoot;

    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue]
    private int $id;

    #[ORM\Column(type: 'float')]
    private float $price;

    #[ORM\ManyToOne(inversedBy: 'prices')]
    #[ORM\JoinColumn(nullable: false)]
    private Product $product;

    public function callPostPersistEvents(): void
    {
        $this->raise($this->product, new ProductPriceCreatedEvent());
    }

    public function getObjectId(): string|int|\Stringable|null
    {
        return $this->id;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getPrice(): float
    {
        return $this->price;
    }

    public function setPrice(float $price): void
    {
        $this->price = $price;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function setProduct(Product $product): void
    {
        $this->product = $product;
    }
}
