<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\TestSuites\Unit;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostFlushEventArgs;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Pierotto\DomainEventBundle\Application\Event\EmittedDomainEvent;
use Pierotto\DomainEventBundle\Domain\Aggregate\AggregateRootInterface;
use Pierotto\DomainEventBundle\Infrastructure\Doctrine\AfterCommitConnection;
use Pierotto\DomainEventBundle\Infrastructure\Event\DomainEvent;
use Pierotto\DomainEventBundle\Infrastructure\Event\EventPublisher;
use Pierotto\DomainEventBundle\Infrastructure\EventListener\DomainEventListener;
use Pierotto\DomainEventBundle\Infrastructure\Http\Request\LocaleContext;
use Pierotto\DomainEventBundle\Tests\Event\ProductCreatedEvent;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\RequestStack;

class DomainEventListenerTest extends TestCase
{
    #[RequiresPhpExtension('pdo_sqlite')]
    public function testItDefersUntilTheOutermostCommitAndDiscardsRollbacks(): void
    {
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
            'wrapperClass' => AfterCommitConnection::class,
        ]);
        $entityManager = self::createStub(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);
        $dispatcher = new EventDispatcher();
        $dispatched = [];
        $dispatcher->addListener(EmittedDomainEvent::class, static function (EmittedDomainEvent $event) use (&$dispatched, $connection): void {
            self::assertFalse($connection->isTransactionActive());
            $dispatched[] = $event->getObjectId();
        });

        $publisher = new EventPublisher();
        $listener = new DomainEventListener(new LocaleContext(new RequestStack(), 'en'), $dispatcher, $publisher);
        $flush = static function (string $id) use ($publisher, $listener, $entityManager): void {
            $publisher->publish(new DomainEvent($id, self::createStub(AggregateRootInterface::class), new ProductCreatedEvent()));
            $listener->postFlush(new PostFlushEventArgs($entityManager));
        };

        $flush('immediate');
        $connection->beginTransaction();
        $flush('rolled back');
        $connection->rollBack();

        $connection->beginTransaction();
        $flush('outer');
        $connection->beginTransaction();
        $flush('savepoint');
        $connection->rollBack();
        $connection->beginTransaction();
        $flush('nested');
        $connection->commit();
        $flush('last');
        self::assertSame(['immediate'], $dispatched);

        $connection->commit();
        self::assertSame(['immediate', 'outer', 'nested', 'last'], $dispatched);
    }

    /**
     * @param list<string> $expectedIds
     */
    #[DataProvider('transactionStates')]
    public function testItThrowsTheFirstFailure(bool $isTransactionActive, array $expectedIds): void
    {
        $dispatchedIds = [];
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(
            EmittedDomainEvent::class,
            static function (EmittedDomainEvent $event) use (&$dispatchedIds): void {
                $dispatchedIds[] = $event->getObjectId();

                if ('3' !== $event->getObjectId()) {
                    throw new \RuntimeException('Failure ' . $event->getObjectId());
                }
            },
        );

        $publisher = new EventPublisher();
        foreach (['1', '2', '3'] as $id) {
            $publisher->publish(new DomainEvent(
                $id,
                self::createStub(AggregateRootInterface::class),
                new ProductCreatedEvent(),
            ));
        }

        $connection = self::createStub(Connection::class);
        $connection->method('isTransactionActive')->willReturn($isTransactionActive);
        $entityManager = self::createStub(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);

        $listener = new DomainEventListener(new LocaleContext(new RequestStack(), 'en'), $dispatcher, $publisher);

        try {
            $listener->postFlush(new PostFlushEventArgs($entityManager));
            self::fail('The failure of the listener was expected to be thrown.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Failure 1', $exception->getMessage());
        }

        $this->assertSame($expectedIds, $dispatchedIds);
    }

    /**
     * @return iterable<string, array{bool, list<string>}>
     */
    public static function transactionStates(): iterable
    {
        yield 'remaining events are dispatched after the flush' => [false, ['1', '2', '3']];
        yield 'dispatch stops inside an outer transaction' => [true, ['1']];
    }
}
