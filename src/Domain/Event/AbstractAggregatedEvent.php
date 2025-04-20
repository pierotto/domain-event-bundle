<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Domain\Event;

use Symfony\Component\Serializer\Attribute\Ignore;

abstract class AbstractAggregatedEvent implements AggregatedEventInterface
{
    /**
     * @var list<EventInterface>
     */
    #[Ignore]
    private array $events = [];

    public function addAggregatedEvent(EventInterface $event): void
    {
        $this->events[] = $event;
    }

    /**
     * @return list<EventInterface>
     */
    public function getEvents(): array
    {
        return $this->events;
    }
}
