<?php declare(strict_types = 1);

namespace Pierotto\DomainEventBundle\Domain\Publisher;

class EventPublisher
{

	/**
	 * @var \Pierotto\DomainEventBundle\Domain\Event\DomainEvent[]
	 */
	private array $events = [];

	/**
	 * @var \Pierotto\DomainEventBundle\Domain\Event\DomainEvent[]
	 */
	private array $aggregatedEvents;


	public function publish(\Pierotto\DomainEventBundle\Domain\Event\DomainEvent $event): void
	{
		if (isset($this->aggregatedEvents) === TRUE) {
			$this->aggregatedEvents[] = $event;
		} else {
			$this->events[] = $event;
		}
	}


	public function aggregate(
		callable $aggregationScope
	): mixed
	{
		$this->aggregatedEvents = [];

		return $aggregationScope();
	}


	/**
	 * @return \Pierotto\DomainEventBundle\Domain\Event\DomainEvent[]
	 */
	public function popEvents(): array
	{
		$this->commitAggregation();
		$events = $this->events;
		$this->events = [];

		return $events;
	}


	private function commitAggregation(): void
	{
		if (isset($this->aggregatedEvents) === FALSE) {
			return;
		}

		$aggregatedEvents = $this->aggregatedEvents;
		unset($this->aggregatedEvents);

		$aggregatedDomainEvents = [];
		foreach ($aggregatedEvents as $domainEvent) {
			$event = $domainEvent->getEvent();
			if ( ! $event instanceof \Pierotto\DomainEventBundle\Domain\Event\AggregatedEventInterface) {
				$this->publish($domainEvent);
				continue;
			}

			$entityClass = \get_class($event);
			if (isset($aggregatedDomainEvents[$entityClass]) === FALSE) {
				$aggregatedDomainEvents[$entityClass] = $domainEvent;
			} else {
				$aggregatedDomainEvents[$entityClass]->getEvent()->addAggregatedEvent($event);
			}
		}

		foreach ($aggregatedDomainEvents as $aggregatedDomainEvent) {
			$this->publish($aggregatedDomainEvent);
		}
	}

}
