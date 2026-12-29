<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\TestSuites\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Pierotto\DomainEventBundle\Application\Event\EmittedDomainEvent;
use Pierotto\DomainEventBundle\Tests\Event\ProductCreatedEvent;
use Pierotto\DomainEventBundle\Tests\Fixtures\Entity\Product;
use Pierotto\DomainEventBundle\Tests\TestSuites\BaseFeatureTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class AfterCommitTest extends BaseFeatureTestCase
{
    public function testItDispatchesOnlyAfterTheOuterCommit(): void
    {
        $collector = $this->getTestEventCollector();
        $this->em->wrapInTransaction(function () use ($collector): void {
            $this->saveProduct();
            self::assertFalse($collector->hasEvent(ProductCreatedEvent::class));
        });

        self::assertSame(1, $collector->countEvent(ProductCreatedEvent::class));
    }

    public function testItDiscardsEventsOnRollback(): void
    {
        $product = null;
        $failure = new \RuntimeException('Abort transaction');

        try {
            $this->em->wrapInTransaction(function () use (&$product, $failure): void {
                $product = $this->saveProduct();
                throw $failure;
            });
        } catch (\RuntimeException $exception) {
            self::assertSame($failure, $exception);
        }

        self::assertInstanceOf(Product::class, $product);
        self::assertNull($this->em->find(Product::class, $product->getId()));
        self::assertFalse($this->getTestEventCollector()->hasEvent(ProductCreatedEvent::class));
    }

    #[DataProvider('transactionMethods')]
    public function testListenerFailureDoesNotTurnACommitIntoARollback(bool $useOrm): void
    {
        /** @var EventDispatcherInterface $dispatcher */
        $dispatcher = self::getContainer()->get('event_dispatcher');
        $dispatcher->addListener(EmittedDomainEvent::class, static function (): void {
            throw new \RuntimeException('Failed to publish product');
        });

        $log = \tempnam(\sys_get_temp_dir(), 'listener');
        self::assertNotFalse($log);
        $previous = \ini_set('error_log', $log);
        self::assertNotFalse($previous);

        try {
            $save = fn (): Product => $this->saveProduct();
            $product = $useOrm
                ? $this->em->wrapInTransaction($save)
                : $this->em->getConnection()->transactional($save);

            self::assertTrue($this->em->isOpen());
            self::assertFalse($this->em->getConnection()->isTransactionActive());
            self::assertSame($product->getId(), $this->refresh($product)->getId());
            self::assertStringContainsString('Failed to publish product', (string) \file_get_contents($log));
        } finally {
            \ini_set('error_log', $previous);
            \unlink($log);
        }
    }

    /** @return iterable<string, array{bool}> */
    public static function transactionMethods(): iterable
    {
        yield 'EntityManager::wrapInTransaction' => [true];
        yield 'Connection::transactional' => [false];
    }

    private function saveProduct(): Product
    {
        $product = new Product();
        $product->setName('Saved');
        $this->em->persist($product);
        $this->em->flush();

        return $product;
    }
}
