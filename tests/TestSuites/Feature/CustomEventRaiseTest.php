<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\TestSuites\Feature;

use Pierotto\DomainEventBundle\Tests\Event\ProductNameChangedEvent;
use Pierotto\DomainEventBundle\Tests\Factory\ProductFactory;
use Pierotto\DomainEventBundle\Tests\TestSuites\BaseFeatureTestCase;

class CustomEventRaiseTest extends BaseFeatureTestCase
{
    public function testItDispatchesCustomRaisedEvent(): void
    {
        ProductFactory::new()->create();

        $collector = $this->getTestEventCollector();

        $this->assertTrue(
            $collector->hasEvent(ProductNameChangedEvent::class),
            'Expected ProductNameChangedEvent to be emitted.',
        );
    }
}
