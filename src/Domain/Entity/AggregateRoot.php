<?php declare(strict_types = 1);

namespace Pierotto\DomainEventBundle\Domain\Entity;

abstract class AggregateRoot
{

	/**
	 * @var \Pierotto\DomainEventBundle\Domain\Event\DomainEvent[]
	 */
	private array $events = [];


	/**
	 * @return \Pierotto\DomainEventBundle\Domain\Event\DomainEvent[]
	 */
	final public function popEvents(): array
	{
		$events = $this->events;
		$this->events = [];

		return $events;
	}


	abstract public function getId(): int|string;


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


	final protected function raise(
		\Pierotto\DomainEventBundle\Domain\Entity\AggregateRoot $entity,
		\Pierotto\DomainEventBundle\Domain\Event\EventInterface $event
	): void
	{
		$this->events[] = new \Pierotto\DomainEventBundle\Domain\Event\DomainEvent(
			$entity,
			$event
		);
	}

}
