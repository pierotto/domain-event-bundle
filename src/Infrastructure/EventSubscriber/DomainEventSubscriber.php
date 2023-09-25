<?php declare(strict_types = 1);

namespace Pierotto\DomainEventBundle\Infrastructure\EventSubscriber;

#[\Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener(\Doctrine\ORM\Events::postPersist)]
#[\Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener(\Doctrine\ORM\Events::postRemove)]
#[\Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener(\Doctrine\ORM\Events::postUpdate)]
#[\Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener(\Doctrine\ORM\Events::postFlush)]
class DomainEventSubscriber
{

	/**
	 * @var array<string>
	 */
	private array $dispatchedEvents = [];


	public function __construct(
		private readonly \Doctrine\ORM\EntityManagerInterface $entityManager,
		private readonly \Pierotto\DomainEventBundle\Domain\Service\Localization $localization,
		private readonly \Symfony\Component\EventDispatcher\EventDispatcherInterface $eventDispatcher,
		private readonly \Pierotto\DomainEventBundle\Domain\Publisher\EventPublisher $eventPublisher,
	)
	{
	}


	public function postPersist(
		\Doctrine\ORM\Event\PostPersistEventArgs $event
	): void
	{
		$entity = $event->getObject();

		if ( ! $entity instanceof \Pierotto\DomainEventBundle\Domain\Entity\AggregateRoot) {
			return;
		}

		$entity->callPostPersistEvents();
		$this->keepEvents($entity);
	}


	public function postUpdate(
		\Doctrine\ORM\Event\PostUpdateEventArgs $event
	): void
	{
		$entity = $event->getObject();

		if ( ! $entity instanceof \Pierotto\DomainEventBundle\Domain\Entity\AggregateRoot) {
			return;
		}

		$entity->callPostUpdateEvents();
		$this->keepEvents($entity);
	}


	public function postRemove(
		\Doctrine\ORM\Event\PostRemoveEventArgs $event
	): void
	{
		$entity = $event->getObject();

		if ( ! $entity instanceof \Pierotto\DomainEventBundle\Domain\Entity\AggregateRoot) {
			return;
		}

		$entity->callPostRemoveEvents();
		$this->keepEvents($entity);
	}


	public function postFlush(
		\Doctrine\ORM\Event\PostFlushEventArgs $event
	): void
	{
		foreach ($this->eventPublisher->popEvents() as $domainEvent) {
			$emittedDomainEvent = new \Pierotto\DomainEventBundle\Domain\Event\EmittedDomainEvent(
				$domainEvent->getEntity()->hasId() ? $domainEvent->getEntity()->getId() : NULL,
				$domainEvent->getEvent(),
				$domainEvent->getOccurredOn(),
				$this->localization->getLocale(),
			);

			if (\in_array(\spl_object_hash($domainEvent), $this->dispatchedEvents, TRUE)) {
				continue;
			}

			$this->eventDispatcher->dispatch(
				$emittedDomainEvent,
				\Pierotto\DomainEventBundle\Domain\Event\EmittedDomainEvent::NAME
			);

			$this->dispatchedEvents[] = \spl_object_hash($domainEvent);
		}

		$this->dispatchedEvents = [];
	}


	private function keepEvents(
		\Pierotto\DomainEventBundle\Domain\Entity\AggregateRoot $entity
	): void
	{
		foreach ($entity->popEvents() as $event) {
			$this->eventPublisher->publish($event);
		}
	}

}
