<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Infrastructure\EventSubscriber;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Pierotto\DomainEventBundle\Domain\Entity\AggregateRootInterface;
use Pierotto\DomainEventBundle\Domain\Event\EmittedDomainEvent;
use Pierotto\DomainEventBundle\Domain\Publisher\EventPublisher;
use Pierotto\DomainEventBundle\Domain\Service\Localization;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

#[AsDoctrineListener(\Doctrine\ORM\Events::postPersist)]
#[AsDoctrineListener(\Doctrine\ORM\Events::postRemove)]
#[AsDoctrineListener(\Doctrine\ORM\Events::postUpdate)]
#[AsDoctrineListener(\Doctrine\ORM\Events::postFlush)]
class DomainEventSubscriber
{
    /**
     * @var array<string>
     */
    private array $dispatchedEvents = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly Localization $localization,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EventPublisher $eventPublisher,
    ) {
    }

    public function postPersist(
        PostPersistEventArgs $event,
    ): void {
        $entity = $event->getObject();

        if (!$entity instanceof AggregateRootInterface) {
            return;
        }

        $entity->callPostPersistEvents();
        $this->keepEvents($entity);
    }

    public function postUpdate(
        PostUpdateEventArgs $event,
    ): void {
        $entity = $event->getObject();

        if (!$entity instanceof AggregateRootInterface) {
            return;
        }

        $entity->callPostUpdateEvents();
        $this->keepEvents($entity);
    }

    public function postRemove(
        PostRemoveEventArgs $event,
    ): void {
        $entity = $event->getObject();

        if (!$entity instanceof AggregateRootInterface) {
            return;
        }

        $entity->callPostRemoveEvents();
        $this->keepEvents($entity);
    }

    public function postFlush(
        PostFlushEventArgs $event,
    ): void {
        foreach ($this->eventPublisher->popEvents() as $domainEvent) {
            $emittedDomainEvent = new EmittedDomainEvent(
                $domainEvent->getEntity()->hasId() ? $domainEvent->getEntity()->getId() : null,
                $domainEvent->getEvent(),
                $domainEvent->getOccurredOn(),
                $this->localization->getLocale(),
            );

            if (\in_array(\spl_object_hash($domainEvent), $this->dispatchedEvents, true)) {
                continue;
            }

            $this->eventDispatcher->dispatch(
                $emittedDomainEvent,
                EmittedDomainEvent::NAME,
            );

            $this->dispatchedEvents[] = \spl_object_hash($domainEvent);
        }

        $this->dispatchedEvents = [];
    }

    private function keepEvents(
        AggregateRootInterface $entity,
    ): void {
        foreach ($entity->popEvents() as $event) {
            $this->eventPublisher->publish($event);
        }
    }
}
