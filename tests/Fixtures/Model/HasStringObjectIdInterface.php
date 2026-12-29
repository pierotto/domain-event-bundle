<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\Fixtures\Model;

interface HasStringObjectIdInterface
{
    public function getObjectId(): ?string;
}
