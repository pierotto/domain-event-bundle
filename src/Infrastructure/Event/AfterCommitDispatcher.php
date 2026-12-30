<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Infrastructure\Event;

use Doctrine\DBAL\Connection;
use Pierotto\DomainEventBundle\Application\Event\EmittedDomainEvent;
use Pierotto\SymfonyCore\Domain\Transaction\AfterCommitInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class AfterCommitDispatcher
{
    /**
     * @param iterable<array-key, Connection> $connections by name, only those already created
     */
    public function __construct(
        private readonly AfterCommitInterface $afterCommit,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly iterable $connections,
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

        $connectionName = $this->getName($connection);
        foreach ($events as $event) {
            $this->afterCommit->run(fn () => $this->dispatchEvent($event), $connectionName);
        }
    }

    private function getName(Connection $connection): string
    {
        foreach ($this->connections as $name => $candidate) {
            if ($candidate === $connection) {
                return (string) $name;
            }
        }

        throw new \LogicException('The domain events were not dispatched, their connection does not belong to an entity manager configured in doctrine.orm.');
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
