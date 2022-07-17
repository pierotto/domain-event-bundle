<?php declare(strict_types = 1);

namespace Pierotto\DomainEventBundle\Event;

class DomainEvent
{

	public function __construct(
		private readonly \Pierotto\DomainEventBundle\Entity\AggregateRoot $entity,
		private readonly string $eventName,
		private readonly \DateTimeImmutable $occurredOn = new \DateTimeImmutable()
	)
	{
	}


	public function getEventName(): string
	{
		return $this->eventName;
	}


	public function getEntity(): \Pierotto\DomainEventBundle\Entity\AggregateRoot
	{
		return $this->entity;
	}


	public function getOccurredOn(): \DateTimeImmutable
	{
		return $this->occurredOn;
	}

}
