<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Domain\Aggregate;

use Pierotto\DomainEventBundle\Domain\Event\EventInterface;
use Pierotto\DomainEventBundle\Infrastructure\Event\RaisedEvent;

interface AggregateRootInterface
{
    /**
     * @return array<RaisedEvent>
     */
    public function popEvents(): array;

    public function getObjectId(): string|int|\Stringable|null;

    public function callPostUpdateEvents(): void;

    public function callPostPersistEvents(): void;

    public function callPostRemoveEvents(): void;

    public function raise(self $entity, EventInterface $event): void;
}
