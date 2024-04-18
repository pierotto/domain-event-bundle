<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Domain\Event;

interface EventInterface
{
    public function getName(): string;
}
