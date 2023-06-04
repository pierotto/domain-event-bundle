<?php declare(strict_types = 1);

namespace Pierotto\DomainEventBundle\Event\Subscriber;

#[\Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener(\Doctrine\ORM\Events::postPersist)]
#[\Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener(\Doctrine\ORM\Events::postRemove)]
#[\Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener(\Doctrine\ORM\Events::postUpdate)]
#[\Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener(\Doctrine\ORM\Events::postFlush)]
class DomainEventSubscriber
{

	/**
	 * @var \Pierotto\DomainEventBundle\Entity\AggregateRoot[]
	 */
	private array $entities = [];

	/**
	 * @var array<string>
	 */
	private array $dispatchedEvents = [];


	public function __construct(
		private readonly \Doctrine\ORM\EntityManagerInterface $entityManager,
		private readonly \Pierotto\DomainEventBundle\Service\Localization $localization,
		private readonly \Symfony\Component\EventDispatcher\EventDispatcherInterface $eventDispatcher
	)
	{

	}


	public function postPersist(
		\Doctrine\ORM\Event\PostPersistEventArgs $event
	): void
	{
		$entity = $event->getObject();

		if ( ! $entity instanceof \Pierotto\DomainEventBundle\Entity\AggregateRoot) {
			return;
		}

		$entity->callPostPersistEvents();
		$this->keepAggregateRoots($entity);
	}


	public function postUpdate(
		\Doctrine\ORM\Event\PostUpdateEventArgs $event
	): void
	{
		$entity = $event->getObject();

		if ( ! $entity instanceof \Pierotto\DomainEventBundle\Entity\AggregateRoot) {
			return;
		}

		$entity->callPostUpdateEvents();
		$this->keepAggregateRoots($entity);
	}


	public function postRemove(
		\Doctrine\ORM\Event\PostRemoveEventArgs $event
	): void
	{
		$entity = $event->getObject();

		if ( ! $entity instanceof \Pierotto\DomainEventBundle\Entity\AggregateRoot) {
			return;
		}

		$entity->callPostRemoveEvents();
		$this->keepAggregateRoots($entity);
	}


	public function postFlush(
		\Doctrine\ORM\Event\PostFlushEventArgs $event
	): void
	{
		foreach ($this->entities as $entity) {

			/** @var array<string, mixed> $changeSet */
			$changeSet = $this->entityManager->getUnitOfWork()->getEntityChangeSet($entity);

			foreach ($entity->popEvents() as $domainEvent) {

				$emittedDomainEvent = new \Pierotto\DomainEventBundle\Event\EmittedDomainEvent(
					$domainEvent->getEntity()->hasId() ? $domainEvent->getEntity()->getId() : NULL,
					$domainEvent->getEventName(),
					$domainEvent->getOccurredOn(),
					$this->localization->getLocale(),
					$changeSet,
					$domainEvent->getData()
				);

				if (\in_array($emittedDomainEvent->getHash(), $this->dispatchedEvents, TRUE)) {
					continue;
				}

				$this->eventDispatcher->dispatch(
					$emittedDomainEvent,
					\Pierotto\DomainEventBundle\Event\EmittedDomainEvent::NAME
				);

				$this->dispatchedEvents[] = $emittedDomainEvent->getHash();
			}
		}

		$this->entities = [];
		$this->dispatchedEvents = [];
	}


	private function keepAggregateRoots(
		\Pierotto\DomainEventBundle\Entity\AggregateRoot $entity
	): void
	{
		$this->entities[] = $entity;
	}

}
