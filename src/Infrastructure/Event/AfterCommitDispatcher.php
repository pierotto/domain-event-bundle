<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Infrastructure\Event;

use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ConnectionRegistry;
use Pierotto\DomainEventBundle\Application\Event\EmittedDomainEvent;
use Pierotto\SymfonyCore\Domain\Transaction\AfterCommitInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class AfterCommitDispatcher
{
    public function __construct(
        private readonly AfterCommitInterface $afterCommit,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly ConnectionRegistry $connectionRegistry,
    ) {
    }

    /**
     * @param list<EmittedDomainEvent> $events
     */
    public function dispatch(array $events, Connection $connection): void
    {
        if ([] === $events) {
            return;
        }

        $connectionName = \array_search($connection, $this->connectionRegistry->getConnections(), true);
        \assert(\is_string($connectionName));

        foreach ($events as $event) {
            $this->afterCommit->run(fn () => $this->dispatchEvent($event), $connectionName);
        }
    }

    private function dispatchEvent(EmittedDomainEvent $event): void
    {
        try {
            $this->eventDispatcher->dispatch($event);
        } catch (\Throwable $throwable) {
            // The exception is only logged, so it has to say which event was lost.
            throw new \RuntimeException(\sprintf('A listener of the domain event "%s" of the object "%s" failed.', $event->getEvent()::class, $event->getObjectId()), previous: $throwable);
        }
    }
}
