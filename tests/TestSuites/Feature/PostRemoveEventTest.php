<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\TestSuites\Feature;

use Pierotto\DomainEventBundle\Tests\Event\ProductRemovedEvent;
use Pierotto\DomainEventBundle\Tests\Factory\ProductFactory;
use Pierotto\DomainEventBundle\Tests\Fixtures\Entity\Product;
use Pierotto\DomainEventBundle\Tests\TestSuites\BaseFeatureTestCase;

class PostRemoveEventTest extends BaseFeatureTestCase
{
    public function testItCallsPostRemoveEvent(): void
    {
        $product = ProductFactory::new()->create();
        /** @var Product $found */
        $found = $this->refresh($product);

        $this->em->remove($found);
        $this->em->flush();

        $collector = $this->getTestEventCollector();

        $this->assertTrue(
            $collector->hasEvent(ProductRemovedEvent::class),
            'Expected ProductRemovedEvent to be emitted.',
        );
    }
}
