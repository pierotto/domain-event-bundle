<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Domain\Publisher;

use Pierotto\DomainEventBundle\Domain\Event\AggregatedEventInterface;
use Pierotto\DomainEventBundle\Domain\Event\DomainEvent;

class EventPublisher
{
    /**
     * @var array<DomainEvent>
     */
    private array $events = [];

    /**
     * @var array<DomainEvent>
     */
    private array $aggregatedEvents;

    public function publish(DomainEvent $event): void
    {
        if (true === isset($this->aggregatedEvents)) {
            $this->aggregatedEvents[] = $event;
        } else {
            $this->events[] = $event;
        }
    }

    public function aggregate(
        callable $aggregationScope,
    ): mixed {
        $this->aggregatedEvents = [];

        return $aggregationScope();
    }

    /**
     * @return array<DomainEvent>
     */
    public function popEvents(): array
    {
        $this->commitAggregation();
        $events = $this->events;
        $this->events = [];

        return $events;
    }

    private function commitAggregation(): void
    {
        if (false === isset($this->aggregatedEvents)) {
            return;
        }

        $aggregatedEvents = $this->aggregatedEvents;
        unset($this->aggregatedEvents);

        $aggregatedDomainEvents = [];
        foreach ($aggregatedEvents as $domainEvent) {
            $event = $domainEvent->getEvent();
            if (!$event instanceof AggregatedEventInterface) {
                $this->publish($domainEvent);
                continue;
            }

            $entityClass = $event::class;
            if (false === isset($aggregatedDomainEvents[$entityClass])) {
                $aggregatedDomainEvents[$entityClass] = $domainEvent;
            } else {
                $aggregatedDomainEvents[$entityClass]->getEvent()->addAggregatedEvent($event);
            }
        }

        foreach ($aggregatedDomainEvents as $aggregatedDomainEvent) {
            $this->publish($aggregatedDomainEvent);
        }
    }
}
