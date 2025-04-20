<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Infrastructure\Event;

use Pierotto\DomainEventBundle\Domain\Aggregate\AggregateRootInterface;
use Pierotto\DomainEventBundle\Domain\Event\EventInterface;

class DomainEvent
{
    public function __construct(
        public readonly string|int|\Stringable|null $id,
        public readonly AggregateRootInterface $entity,
        public readonly EventInterface $event,
        public readonly \DateTimeImmutable $occurredOn = new \DateTimeImmutable(),
    ) {
    }
}
