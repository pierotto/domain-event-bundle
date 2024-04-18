<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Domain\Entity;

use Pierotto\DomainEventBundle\Domain\Event\DomainEvent;
use Pierotto\DomainEventBundle\Domain\Event\EventInterface;

trait AggregateRoot
{
    /**
     * @var array<DomainEvent>
     */
    private array $events = [];

    /**
     * @return array<DomainEvent>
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

    public function raise(
        AggregateRootInterface $entity,
        EventInterface $event,
    ): void {
        $this->events[] = new DomainEvent(
            $entity,
            $event,
        );
    }
}
