<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\Fixtures\Model;

use Pierotto\DomainEventBundle\Domain\Aggregate\AggregateRootInterface;

interface AggregateRootFirstInterface extends AggregateRootInterface, HasStringObjectIdInterface
{
}
