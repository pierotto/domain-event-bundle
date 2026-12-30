<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Infrastructure\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnClearEventArgs;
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
        $this->keepEvents($entity, $event->getObjectManager());
    }

    public function postUpdate(PostUpdateEventArgs $event): void
    {
        $entity = $event->getObject();
        if (!$entity instanceof AggregateRootInterface) {
            return;
        }

        $entity->callPostUpdateEvents();
        $this->keepEvents($entity, $event->getObjectManager());
    }

    public function preRemove(PreRemoveEventArgs $event): void
    {
        $entity = $event->getObject();
        if (!$entity instanceof AggregateRootInterface) {
            return;
        }

        $entity->callPostRemoveEvents();
        $this->keepEvents($entity, $event->getObjectManager());
    }

    public function postFlush(PostFlushEventArgs $event): void
    {
        $entityManager = $event->getObjectManager();
        if (null !== $this->afterCommitDispatcher) {
            $this->afterCommitDispatcher->dispatch(
                \array_map($this->createEmittedEvent(...), $this->eventPublisher->popEvents($entityManager)),
                $entityManager->getConnection(),
            );

            return;
        }

        $isInsideOuterTransaction = $entityManager->getConnection()->isTransactionActive();
        $firstFailure = null;

        foreach ($this->eventPublisher->popEvents() as $domainEvent) {
            $emittedDomainEvent = $this->createEmittedEvent($domainEvent);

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

    public function onClear(OnClearEventArgs $event): void
    {
        $this->eventPublisher->popEvents(null === $this->afterCommitDispatcher ? null : $event->getObjectManager());
    }

    private function createEmittedEvent(DomainEvent $domainEvent): EmittedDomainEvent
    {
        return new EmittedDomainEvent(
            objectId: $domainEvent->id,
            event: $domainEvent->event,
            occurredOn: $domainEvent->occurredOn,
            locale: $this->localeContext->get(),
        );
    }

    private function keepEvents(AggregateRootInterface $entity, EntityManagerInterface $entityManager): void
    {
        foreach ($entity->popEvents() as $raisedEvent) {
            $domainEvent = new DomainEvent(
                id: $raisedEvent->entity->getObjectId(),
                entity: $raisedEvent->entity,
                event: $raisedEvent->event,
                occurredOn: $raisedEvent->occurredOn,
            );

            $this->eventPublisher->publish($domainEvent, null === $this->afterCommitDispatcher ? null : $entityManager);
        }
    }
}
