<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\TestSuites;

use Pierotto\DomainEventBundle\Application\Event\EmittedDomainEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class TestEventCollector implements EventSubscriberInterface
{
    /** @var array<EmittedDomainEvent> */
    private array $events = [];

    public static function getSubscribedEvents(): array
    {
        return [
            EmittedDomainEvent::class => 'onDomainEvent',
        ];
    }

    public function onDomainEvent(EmittedDomainEvent $event): void
    {
        $this->events[] = $event;
    }

    public function hasEvent(string $eventClass): bool
    {
        foreach ($this->events as $event) {
            if ($event->getEvent() instanceof $eventClass) {
                return true;
            }
        }

        return false;
    }

    public function countEvent(string $eventClass): int
    {
        $events = 0;

        foreach ($this->events as $event) {
            if ($event->getEvent() instanceof $eventClass) {
                ++$events;
            }
        }

        return $events;
    }

    public function clearEvents(): void
    {
        $this->events = [];
    }
}
