<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Infrastructure\Event;

use Pierotto\DomainEventBundle\Application\Publisher\EventAggregatorInterface;

class EventAggregator implements EventAggregatorInterface
{
    public function __construct(
        private readonly EventPublisher $eventPublisher,
    ) {
    }

    public function aggregate(callable $scope): mixed
    {
        return $this->eventPublisher->aggregate($scope);
    }
}
