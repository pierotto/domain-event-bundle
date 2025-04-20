<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Infrastructure\Event;

use Pierotto\DomainEventBundle\Domain\Aggregate\AggregateRootInterface;
use Pierotto\DomainEventBundle\Domain\Event\EventInterface;

class RaisedEvent
{
    public function __construct(
        public readonly AggregateRootInterface $entity,
        public readonly EventInterface $event,
        public readonly \DateTimeImmutable $occurredOn = new \DateTimeImmutable(),
    ) {
    }
}
