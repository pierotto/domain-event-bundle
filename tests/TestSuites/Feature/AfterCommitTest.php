<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\TestSuites\Feature;

use Doctrine\DBAL\Exception\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Pierotto\DomainEventBundle\Application\Event\EmittedDomainEvent;
use Pierotto\DomainEventBundle\Tests\Event\ProductCreatedEvent;
use Pierotto\DomainEventBundle\Tests\Event\ProductNameChangedEvent;
use Pierotto\DomainEventBundle\Tests\Event\ProductRemovedEvent;
use Pierotto\DomainEventBundle\Tests\Fixtures\Entity\Product;
use Pierotto\DomainEventBundle\Tests\TestSuites\BaseFeatureTestCase;
use Symfony\Component\ErrorHandler\BufferingLogger;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class AfterCommitTest extends BaseFeatureTestCase
{
    /**
     * @var list<EmittedDomainEvent>
     */
    private array $dispatched = [];

    protected function setUp(): void
    {
        self::bootKernel(['environment' => 'after_commit']);

        parent::setUp();

        $this->listen(function (EmittedDomainEvent $event): void {
            if ($event->getEvent() instanceof ProductCreatedEvent) {
                $this->dispatched[] = $event;
            }
        });
    }

    protected function tearDown(): void
    {
        // The logger prints what is left in it.
        $this->logger()->cleanLogs();

        parent::tearDown();
    }

    public function testItDispatchesAtOnceWithoutAnOuterTransaction(): void
    {
        $id = $this->save();

        $this->assertDispatched([$id]);
    }

    public function testEventsOfSeveralFlushesWaitForTheOutermostCommit(): void
    {
        $connection = $this->em->getConnection();
        $isTransactionActive = null;
        $this->listen(static function () use ($connection, &$isTransactionActive): void {
            $isTransactionActive = $connection->isTransactionActive();
        });

        $connection->beginTransaction();
        $first = $this->save();
        $connection->beginTransaction();
        $second = $this->save();
        $connection->commit();
        $this->assertDispatched([]);
        $connection->commit();

        $this->assertDispatched([$first, $second]);
        $this->assertFalse($isTransactionActive);

        $connection->transactional(static fn (): null => null);
        $this->assertDispatched([$first, $second]);
    }

    public function testRollbackOfTheOutermostTransactionDiscardsEvents(): void
    {
        $connection = $this->em->getConnection();
        $connection->beginTransaction();
        $this->save();
        $connection->beginTransaction();
        $this->save();
        $connection->commit();
        $connection->rollBack();

        $next = $this->save();

        $this->assertDispatched([$next]);
    }

    public function testRollbackOfAnInnerTransactionDiscardsOnlyItsEvents(): void
    {
        $connection = $this->em->getConnection();
        $connection->beginTransaction();
        $before = $this->save();
        $connection->beginTransaction();
        $this->save();
        $connection->rollBack();
        $after = $this->save();
        $connection->commit();

        $this->assertDispatched([$before, $after]);
    }

    public function testFailedFlushDiscardsOnlyItsOwnEvents(): void
    {
        $connection = $this->em->getConnection();
        $connection->beginTransaction();
        $saved = $this->save();

        try {
            $this->em->persist($this->product());
            $this->save(\str_repeat('a', 256));
            self::fail('The flush was expected to fail.');
        } catch (DriverException) {
        }

        $connection->commit();
        $this->assertDispatched([$saved]);

        $this->registry()->resetManager();
        $next = $this->save();
        $this->assertDispatched([$saved, $next]);
    }

    public function testClearAfterTheFlushKeepsEvents(): void
    {
        $id = $this->em->wrapInTransaction(function (): string {
            $id = $this->save();
            $this->em->clear();

            return $id;
        });

        $this->assertDispatched([$id]);
    }

    public function testEventCarriesTheLocaleOfTheFlush(): void
    {
        $request = new Request();
        $request->setLocale('cs');
        /** @var RequestStack $requestStack */
        $requestStack = self::getContainer()->get('request_stack');
        $requestStack->push($request);

        $this->em->wrapInTransaction(function () use ($request): void {
            $this->save();
            $request->setLocale('de');
        });

        $this->assertSame(['cs'], \array_map(static fn (EmittedDomainEvent $event): string => $event->getLocale(), $this->dispatched));
    }

    public function testFailureOfAListenerDoesNotReachTheCallerNorStopOtherEvents(): void
    {
        $connection = $this->em->getConnection();
        $attempts = 0;
        $this->listen(static function () use (&$attempts): void {
            ++$attempts;

            throw new \RuntimeException('Queue is down.');
        }, 100);

        $connection->beginTransaction();
        $id = $this->save();
        $this->save();
        $connection->commit();
        $this->save();

        // Every product raises two events.
        $this->assertSame(6, $attempts);
        $errors = \array_column(\array_filter($this->logger()->cleanLogs(), static fn (array $log): bool => 'error' === $log[0]), 2);
        $this->assertCount(6, $errors);
        $this->assertSame(\sprintf('A listener of the domain event "%s" of the object "%s" failed.', ProductNameChangedEvent::class, $id), $errors[0]['exception']->getMessage());
        $this->assertSame('Queue is down.', $errors[0]['exception']->getPrevious()->getMessage());
        $this->assertSame(1, (int) $connection->fetchOne('SELECT COUNT(*) FROM Product WHERE id = ?', [$id]));
    }

    public function testEventsWaitForTheConnectionOfTheirEntityManager(): void
    {
        /** @var EntityManagerInterface $other */
        $other = $this->registry()->getManager('other');

        $this->em->getConnection()->beginTransaction();
        $other->getConnection()->beginTransaction();
        $id = $this->save(entityManager: $other);
        $this->em->getConnection()->commit();
        $this->assertDispatched([]);
        $other->getConnection()->commit();

        $this->assertDispatched([$id]);
    }

    public function testAnotherEntityManagerDoesNotTakeEvents(): void
    {
        /** @var EntityManagerInterface $other */
        $other = $this->registry()->getManager('other');
        $product = $this->em->find(Product::class, $this->save());
        \assert(null !== $product);
        $removals = 0;
        $this->listen(static function (EmittedDomainEvent $event) use (&$removals): void {
            $removals += (int) ($event->getEvent() instanceof ProductRemovedEvent);
        });

        $this->em->getConnection()->beginTransaction();
        $this->em->remove($product);
        $other->flush();
        $other->clear();
        $this->em->flush();
        $this->assertSame(0, $removals);
        $this->em->getConnection()->commit();

        $this->assertSame(1, $removals);
    }

    private function save(string $name = 'Product', ?EntityManagerInterface $entityManager = null): string
    {
        $entityManager ??= $this->em;
        $product = $this->product($name);
        $entityManager->persist($product);
        $entityManager->flush();

        return (string) $product->getId();
    }

    private function product(string $name = 'Product'): Product
    {
        $product = new Product();
        $product->setName($name);

        return $product;
    }

    private function listen(\Closure $listener, int $priority = 0): void
    {
        /** @var EventDispatcherInterface $dispatcher */
        $dispatcher = self::getContainer()->get('event_dispatcher');
        $dispatcher->addListener(EmittedDomainEvent::class, $listener, $priority);
    }

    private function logger(): BufferingLogger
    {
        /** @var BufferingLogger $logger */
        $logger = self::getContainer()->get('logger');

        return $logger;
    }

    private function registry(): ManagerRegistry
    {
        /** @var ManagerRegistry $registry */
        $registry = self::getContainer()->get('doctrine');

        return $registry;
    }

    /**
     * @param list<string> $ids
     */
    private function assertDispatched(array $ids): void
    {
        $this->assertSame($ids, \array_map(static fn (EmittedDomainEvent $event): ?string => $event->getObjectId(), $this->dispatched));
    }
}
