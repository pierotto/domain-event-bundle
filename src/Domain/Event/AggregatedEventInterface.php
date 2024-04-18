<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Domain\Event;

interface AggregatedEventInterface extends EventInterface
{
    public function addAggregatedEvent(EventInterface $event): void;
}
