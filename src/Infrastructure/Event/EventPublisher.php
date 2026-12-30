<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Infrastructure\Event;

use Doctrine\ORM\EntityManagerInterface;
use Pierotto\DomainEventBundle\Domain\Event\AggregatedEventInterface;

class EventPublisher
{
    /**
     * @var list<array{DomainEvent, EntityManagerInterface|null}>
     */
    private array $events = [];

    private bool $isAggregating = false;

    public function publish(DomainEvent $event, ?EntityManagerInterface $entityManager = null): void
    {
        if (
            !$this->isAggregating
            || !$event->event instanceof AggregatedEventInterface
        ) {
            $this->events[] = [$event, $entityManager];

            return;
        }

        $key = \get_class($event->event) . '#' . $event->id;

        foreach ($this->events as [$existingEvent, $existingManager]) {
            if (
                $existingManager === $entityManager
                && $existingEvent->event instanceof AggregatedEventInterface
                && \get_class($existingEvent->event) . '#' . $existingEvent->id === $key
            ) {
                $existingEvent->event->addAggregatedEvent($event->event);

                return;
            }
        }

        $this->events[] = [$event, $entityManager];
    }

    /**
     * @return list<DomainEvent> all events, or only those published for the given entity manager
     */
    public function popEvents(?EntityManagerInterface $entityManager = null): array
    {
        $popped = [];
        $kept = [];
        foreach ($this->events as $published) {
            if (null === $entityManager || $published[1] === $entityManager) {
                $popped[] = $published[0];
            } else {
                $kept[] = $published;
            }
        }

        $this->events = $kept;

        return $popped;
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
