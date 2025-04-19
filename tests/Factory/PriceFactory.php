<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\Factory;

use Pierotto\DomainEventBundle\Tests\Fixtures\Entity\Price;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Price>
 */
class PriceFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Price::class;
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaults(): array
    {
        return [
            'price' => self::faker()->randomFloat(2, 0, 1000),
        ];
    }
}
