<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Domain\Aggregate;

use Pierotto\DomainEventBundle\Domain\Event\EventInterface;
use Pierotto\DomainEventBundle\Infrastructure\Event\RaisedEvent;

trait AggregateRoot
{
    /**
     * @var array<RaisedEvent>
     */
    private array $events = [];

    /**
     * @return array<RaisedEvent>
     */
    public function popEvents(): array
    {
        $events = $this->events;
        $this->events = [];

        return $events;
    }

    public function callPostUpdateEvents(): void
    {
    }

    public function callPostPersistEvents(): void
    {
    }

    public function callPostRemoveEvents(): void
    {
    }

    public function raise(AggregateRootInterface $entity, EventInterface $event): void
    {
        $this->events[] = new RaisedEvent(
            entity: $entity,
            event: $event,
        );
    }
}
