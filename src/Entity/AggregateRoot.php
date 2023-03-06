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


	abstract public function getId(): int;


	abstract public function hasId(): bool;


	public function callPostUpdateEvents(): void
	{

	}


	public function callPostPersistEvents(): void
	{

	}


	public function callPostRemoveEvents(): void
	{

	}


	/**
	 * @param array<mixed> $data
	 */
	final protected function raise(
		\Pierotto\DomainEventBundle\Entity\AggregateRoot $entity,
		string $eventName,
		array $data = []
	): void
	{
		$this->events[] = new \Pierotto\DomainEventBundle\Event\DomainEvent(
			$entity,
			$eventName,
			$data
		);
	}

}
