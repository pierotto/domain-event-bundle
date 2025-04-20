<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\TestSuites\Feature;

use Pierotto\DomainEventBundle\Tests\Event\ProductUpdatedEvent;
use Pierotto\DomainEventBundle\Tests\Factory\ProductFactory;
use Pierotto\DomainEventBundle\Tests\Fixtures\Entity\Product;
use Pierotto\DomainEventBundle\Tests\TestSuites\BaseFeatureTestCase;

class PostUpdateEventTest extends BaseFeatureTestCase
{
    public function testItCallsPostUpdateEvent(): void
    {
        $product = ProductFactory::new()->create();
        /** @var Product $product */
        $product = $this->refresh($product);

        $product->setName('New product name');
        $this->em->flush();

        /** @var Product $found */
        $found = $this->refresh($product);

        $collector = $this->getTestEventCollector();

        $this->assertSame('New product name', $found->getName());
        $this->assertTrue(
            $collector->hasEvent(ProductUpdatedEvent::class),
            'Expected ProductUpdatedEvent to be emitted.',
        );
    }
}
