<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Application\Publisher;

interface EventAggregatorInterface
{
    public function aggregate(callable $scope): mixed;
}
