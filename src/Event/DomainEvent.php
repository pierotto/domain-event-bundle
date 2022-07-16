<?php declare(strict_types = 1);

namespace Pierotto\DomainEventBundle\Event;

class DomainEvent
{

	public function __construct(
		private readonly int $id,
		private readonly string $eventName,
		private readonly \DateTimeImmutable $occurredOn = new \DateTimeImmutable()
	)
	{
	}


	public function getEventName(): string
	{
		return $this->eventName;
	}


	public function getId(): int
	{
		return $this->id;
	}


	public function getOccurredOn(): \DateTimeImmutable
	{
		return $this->occurredOn;
	}

}
