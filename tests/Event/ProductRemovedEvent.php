<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\Event;

use Pierotto\DomainEventBundle\Domain\Event\EventInterface;

class ProductRemovedEvent implements EventInterface
{
    public function getName(): string
    {
        return 'product.removed';
    }
}
