<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\TestSuites\Feature;

use Pierotto\DomainEventBundle\Application\Publisher\EventAggregatorInterface;
use Pierotto\DomainEventBundle\Tests\Event\ProductPriceCreatedEvent;
use Pierotto\DomainEventBundle\Tests\Factory\PriceFactory;
use Pierotto\DomainEventBundle\Tests\Factory\ProductFactory;
use Pierotto\DomainEventBundle\Tests\Fixtures\Entity\Product;
use Pierotto\DomainEventBundle\Tests\TestSuites\BaseFeatureTestCase;

class EventAggregationTest extends BaseFeatureTestCase
{
    public function testItAggregatesMultipleEvents(): void
    {
        /** @var EventAggregatorInterface $eventAggregator */
        $eventAggregator = self::getContainer()->get(EventAggregatorInterface::class);

        $product = ProductFactory::new()->create();
        /** @var Product $product */
        $product = $this->refresh($product);

        $eventAggregator->aggregate(function () use ($product): void {
            for ($i = 0; $i < 3; ++$i) {
                $price = PriceFactory::new()->withoutPersisting()->create();
                $product->addPrice($price);
            }

            $this->em->flush();
        });

        $collector = $this->getTestEventCollector();

        $this->assertEquals(1, $collector->countEvent(ProductPriceCreatedEvent::class));
    }
}
