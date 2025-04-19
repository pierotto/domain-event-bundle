<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\Event;

use Pierotto\DomainEventBundle\Domain\Event\AbstractAggregatedEvent;

class ProductPriceCreatedEvent extends AbstractAggregatedEvent
{
    public function getName(): string
    {
        return 'product.price.changed';
    }
}
