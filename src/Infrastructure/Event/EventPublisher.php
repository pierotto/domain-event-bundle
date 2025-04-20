<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Infrastructure\Event;

use Pierotto\DomainEventBundle\Domain\Event\AggregatedEventInterface;

class EventPublisher
{
    /**
     * @var array<DomainEvent>
     */
    private array $events = [];

    private bool $isAggregating = false;

    public function publish(DomainEvent $event): void
    {
        if (
            !$this->isAggregating
            || !$event->event instanceof AggregatedEventInterface
        ) {
            $this->events[] = $event;

            return;
        }

        $key = \get_class($event->event) . '#' . $event->id;

        foreach ($this->events as $existingEvent) {
            if (
                $existingEvent->event instanceof AggregatedEventInterface
                && \get_class($existingEvent->event) . '#' . $existingEvent->id === $key
            ) {
                $existingEvent->event->addAggregatedEvent($event->event);

                return;
            }
        }

        $this->events[] = $event;
    }

    /**
     * @return array<DomainEvent>
     */
    public function popEvents(): array
    {
        $events = $this->events;
        $this->events = [];

        return $events;
    }

    public function aggregate(callable $scope): mixed
    {
        $this->isAggregating = true;

        try {
            return $scope();
        } finally {
            $this->isAggregating = false;
        }
    }
}
