<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Infrastructure\EventListener;

use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Pierotto\DomainEventBundle\Application\Event\EmittedDomainEvent;
use Pierotto\DomainEventBundle\Domain\Aggregate\AggregateRootInterface;
use Pierotto\DomainEventBundle\Infrastructure\Event\AfterCommitDispatcher;
use Pierotto\DomainEventBundle\Infrastructure\Event\DomainEvent;
use Pierotto\DomainEventBundle\Infrastructure\Event\EventPublisher;
use Pierotto\DomainEventBundle\Infrastructure\Http\Request\LocaleContext;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class DomainEventListener
{
    public function __construct(
        private readonly LocaleContext $localeContext,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EventPublisher $eventPublisher,
        private readonly ?AfterCommitDispatcher $afterCommitDispatcher = null,
    ) {
    }

    public function postPersist(PostPersistEventArgs $event): void
    {
        $entity = $event->getObject();
        if (!$entity instanceof AggregateRootInterface) {
            return;
        }

        $entity->callPostPersistEvents();
        $this->keepEvents($entity);
    }

    public function postUpdate(PostUpdateEventArgs $event): void
    {
        $entity = $event->getObject();
        if (!$entity instanceof AggregateRootInterface) {
            return;
        }

        $entity->callPostUpdateEvents();
        $this->keepEvents($entity);
    }

    public function preRemove(PreRemoveEventArgs $event): void
    {
        $entity = $event->getObject();
        if (!$entity instanceof AggregateRootInterface) {
            return;
        }

        $entity->callPostRemoveEvents();
        $this->keepEvents($entity);
    }

    public function postFlush(PostFlushEventArgs $event): void
    {
        $connection = $event->getObjectManager()->getConnection();
        $emittedDomainEvents = [];

        foreach ($this->eventPublisher->popEvents() as $domainEvent) {
            $emittedDomainEvents[] = new EmittedDomainEvent(
                objectId: $domainEvent->id,
                event: $domainEvent->event,
                occurredOn: $domainEvent->occurredOn,
                locale: $this->localeContext->get(),
            );
        }

        if (null !== $this->afterCommitDispatcher) {
            $this->afterCommitDispatcher->dispatch($emittedDomainEvents, $connection);

            return;
        }

        $isInsideOuterTransaction = $connection->isTransactionActive();
        $firstFailure = null;

        foreach ($emittedDomainEvents as $emittedDomainEvent) {
            try {
                $this->eventDispatcher->dispatch($emittedDomainEvent);
            } catch (\Throwable $throwable) {
                if ($isInsideOuterTransaction) {
                    throw $throwable;
                }

                $firstFailure ??= $throwable;
            }
        }

        if (null !== $firstFailure) {
            throw $firstFailure;
        }
    }

    public function onClear(): void
    {
        $this->eventPublisher->popEvents();
    }

    private function keepEvents(AggregateRootInterface $entity): void
    {
        foreach ($entity->popEvents() as $raisedEvent) {
            $domainEvent = new DomainEvent(
                id: $raisedEvent->entity->getObjectId(),
                entity: $raisedEvent->entity,
                event: $raisedEvent->event,
                occurredOn: $raisedEvent->occurredOn,
            );

            $this->eventPublisher->publish($domainEvent);
        }
    }
}
