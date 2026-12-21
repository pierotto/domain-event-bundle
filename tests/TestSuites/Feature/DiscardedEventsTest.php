<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\TestSuites\Feature;

use Doctrine\DBAL\Exception\DriverException;
use Doctrine\Persistence\ManagerRegistry;
use Pierotto\DomainEventBundle\Tests\Event\ProductCreatedEvent;
use Pierotto\DomainEventBundle\Tests\Event\ProductRemovedEvent;
use Pierotto\DomainEventBundle\Tests\Factory\ProductFactory;
use Pierotto\DomainEventBundle\Tests\Fixtures\Entity\Product;
use Pierotto\DomainEventBundle\Tests\TestSuites\BaseFeatureTestCase;

class DiscardedEventsTest extends BaseFeatureTestCase
{
    public function testItDiscardsEventsOfFailedFlush(): void
    {
        $product = ProductFactory::new()->create();
        /** @var Product $product */
        $product = $this->refresh($product);
        $collector = $this->getTestEventCollector();
        $collector->clearEvents();

        $notSaved = new Product();
        $notSaved->setName('Not saved');
        $this->em->persist($notSaved);
        $product->setName(\str_repeat('a', 256));

        try {
            $this->em->flush();
            self::fail('The flush was expected to fail.');
        } catch (DriverException) {
        }

        /** @var ManagerRegistry $registry */
        $registry = self::getContainer()->get('doctrine');
        $em = $registry->resetManager();

        $saved = new Product();
        $saved->setName('Saved');
        $em->persist($saved);
        $em->flush();

        $this->assertSame(1, $collector->countEvent(ProductCreatedEvent::class));
    }

    public function testItDiscardsEventsOfRemovalThatWasNotFlushed(): void
    {
        $product = ProductFactory::new()->create();
        /** @var Product $product */
        $product = $this->refresh($product);

        $this->em->remove($product);
        $this->em->clear();
        $this->em->flush();

        $this->assertFalse($this->getTestEventCollector()->hasEvent(ProductRemovedEvent::class));
    }
}
