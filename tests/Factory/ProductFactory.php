<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\Factory;

use Pierotto\DomainEventBundle\Tests\Fixtures\Entity\Product;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Product>
 */
class ProductFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Product::class;
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaults(): array
    {
        return [
            'name' => self::faker()->text(50),
        ];
    }
}
