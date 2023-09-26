<?php declare(strict_types = 1);

namespace Pierotto\DomainEventBundle\Domain\Event;

interface AggregatedEventInterface extends \Pierotto\DomainEventBundle\Domain\Event\EventInterface
{

	public function addAggregatedEvent(\Pierotto\DomainEventBundle\Domain\Event\EventInterface $event): void;

}
