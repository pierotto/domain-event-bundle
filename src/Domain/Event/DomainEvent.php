<?php declare(strict_types = 1);

namespace Pierotto\DomainEventBundle\Domain\Event;

class DomainEvent
{

	public function __construct(
		private readonly \Pierotto\DomainEventBundle\Domain\Entity\AggregateRoot $entity,
		private readonly \Pierotto\DomainEventBundle\Domain\Event\EventInterface $event,
		private readonly \DateTimeImmutable $occurredOn = new \DateTimeImmutable(),
	)
	{
	}


	public function getEntity(): \Pierotto\DomainEventBundle\Domain\Entity\AggregateRoot
	{
		return $this->entity;
	}


	public function getEvent(): \Pierotto\DomainEventBundle\Domain\Event\EventInterface
	{
		return $this->event;
	}


	public function getOccurredOn(): \DateTimeImmutable
	{
		return $this->occurredOn;
	}

}
