<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Domain\Entity;

use Pierotto\DomainEventBundle\Domain\Event\DomainEvent;
use Pierotto\DomainEventBundle\Domain\Event\EventInterface;

interface AggregateRootInterface
{
    /**
     * @return array<DomainEvent>
     */
    public function popEvents(): array;

    public function getId(): int|string;

    public function hasId(): bool;

    public function callPostUpdateEvents(): void;

    public function callPostPersistEvents(): void;

    public function callPostRemoveEvents(): void;

    public function raise(
        self $entity,
        EventInterface $event,
    ): void;
}
