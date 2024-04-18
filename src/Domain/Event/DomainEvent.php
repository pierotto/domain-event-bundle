<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Domain\Event;

use Pierotto\DomainEventBundle\Domain\Entity\AggregateRootInterface;

class DomainEvent
{
    public function __construct(
        private readonly AggregateRootInterface $entity,
        private readonly EventInterface $event,
        private readonly \DateTimeImmutable $occurredOn = new \DateTimeImmutable(),
    ) {
    }

    public function getEntity(): AggregateRootInterface
    {
        return $this->entity;
    }

    public function getEvent(): EventInterface
    {
        return $this->event;
    }

    public function getOccurredOn(): \DateTimeImmutable
    {
        return $this->occurredOn;
    }
}
