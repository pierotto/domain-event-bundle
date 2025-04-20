<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\TestSuites\Feature;

use Pierotto\DomainEventBundle\Tests\Event\ProductCreatedEvent;
use Pierotto\DomainEventBundle\Tests\Factory\ProductFactory;
use Pierotto\DomainEventBundle\Tests\Fixtures\Entity\Product;
use Pierotto\DomainEventBundle\Tests\TestSuites\BaseFeatureTestCase;

class PostPersistEventTest extends BaseFeatureTestCase
{
    public function testItCallsPostPersistEvent(): void
    {
        $product = ProductFactory::new()->create();
        /** @var Product $found */
        $found = $this->refresh($product);

        $collector = $this->getTestEventCollector();

        $this->assertSame($product->getName(), $found->getName());
        $this->assertTrue(
            $collector->hasEvent(ProductCreatedEvent::class),
            'Expected ProductCreatedEvent to be emitted.',
        );
    }
}
