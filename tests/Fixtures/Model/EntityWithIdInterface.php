<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\Fixtures\Model;

interface EntityWithIdInterface
{
    public function getId(): int;
}
