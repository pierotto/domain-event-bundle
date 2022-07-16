<?php declare(strict_types = 1);

namespace Pierotto\DomainEventBundle\Entity;

abstract class AggregateRoot
{

	/**
	 * @var \Pierotto\DomainEventBundle\Event\DomainEvent[]
	 */
	private array $events = [];


	/**
	 * @return \Pierotto\DomainEventBundle\Event\DomainEvent[]
	 */
	final public function popEvents(): array
	{
		$events = $this->events;
		$this->events = [];

		return $events;
	}


	public function callPostUpdateEvents(): void
	{

	}


	public function callPostPersistEvents(): void
	{

	}


	public function callPostRemoveEvents(): void
	{

	}


	final protected function raise(
		int $id,
		string $eventName
	): void
	{
		$this->events[] = new \Pierotto\DomainEventBundle\Event\DomainEvent(
			$id,
			$eventName
		);
	}

}
