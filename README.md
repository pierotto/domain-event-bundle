# Domain event bundle
An extension for Symfony, enabling the use of domain events, triggered after specific changes.

## Requirements

- PHP 8.5 or higher
- Symfony 8.1 or higher
- Doctrine ORM 3.3 or higher with DoctrineBundle 3.3 or higher

## Installation

Install the bundle with composer:

```bash
composer require pierotto/domain-event-bundle
```

If you're using Symfony Flex, the bundle will be registered automatically.

Otherwise, register the bundle manually:

```php
// config/bundles.php
return [
    Pierotto\DomainEventBundle\DomainEventBundle::class => ['all' => true],
];
```

The bundle works without any configuration, the only option is [`dispatch_after_commit`](#dispatching-after-the-commit). Outside of a request, events carry the `default_locale` of the framework.

## Usage

To use the domain event system, your entity must implement `AggregateRootInterface` and use the `AggregateRoot` trait.

To raise a domain event from your entity, use the `raise` method. This method expects:
- a reference to the aggregate root (typically `$this`)
- an event object that implements `EventInterface`

The event object may contain any additional data in its constructor.

```php
<?php

namespace MyProject\Entity;

use Pierotto\DomainEventBundle\Domain\Aggregate\AggregateRoot;
use Pierotto\DomainEventBundle\Domain\Event\EventInterface;
use Pierotto\DomainEventBundle\Domain\Aggregate\AggregateRootInterface;

class Page implements AggregateRootInterface
{
    use AggregateRoot;

    private string $id;

    private string $name;

    public function getObjectId(): string
    {
        return $this->id;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
        $this->raise($this, new PageNameChangedEvent($name));
    }
}
```

### Creating a domain event

```php
<?php

namespace MyProject\Event;

use Pierotto\DomainEventBundle\Domain\Event\EventInterface;

final class PageNameChangedEvent implements EventInterface
{
    public function __construct(public readonly string $name) {}
}
```

Each event must implement the `EventInterface`. The interface is a marker only, the event is identified by its class name.

### Aggregating domain events

```php
<?php

namespace MyProject\Event;

use Pierotto\DomainEventBundle\Domain\Event\AbstractAggregatedEvent;

final class PageNameChangedEvent extends AbstractAggregatedEvent
{
    public function __construct(public readonly string $name) {}
}
```

To enable aggregation for a domain event, extend `AbstractAggregatedEvent`.  
Events will be aggregated by their class and the ID of the entity the event was raised on.  
This allows combining multiple similar events into a single aggregated event during dispatch.

Every event is wrapped in an `EmittedDomainEvent`, which contains the ID of the entity, the original event, the time it was raised and the current locale. It is dispatched once the entity has been flushed.


### Listening to domain events using a subscriber

```php
<?php

namespace MyProject\Event\Subscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Pierotto\DomainEventBundle\Application\Event\EmittedDomainEvent;

class EmittedDomainEventSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            EmittedDomainEvent::class => 'onEmittedDomainEvent',
        ];
    }
}
```

After a successful `flush()`, a new `EmittedDomainEvent` is dispatched for each raised event. Events of a failed `flush()`, or of changes discarded by `EntityManager::clear()`, are never dispatched.

**The events are dispatched after the flush, not after the commit of an outer transaction.** When you call `flush()` inside `beginTransaction()` or `wrapInTransaction()`, the listeners run before the commit, so a later rollback does not take back what they have already done. Keep side effects that must not survive a rollback (e-mails, calls to other systems) out of synchronous listeners in that case, or [dispatch after the commit](#dispatching-after-the-commit).

When a listener throws, the remaining events are still dispatched and the first exception is thrown at the end. Inside an outer transaction the dispatch stops at once, because the exception usually rolls the transaction back.

The package does not include further processing of the event. The event can be processed arbitrarily, e.g. by queuing it with RabbitMQ. For possible serialization, the package contains a normalizer and a denormalizer, which is responsible for the correct storage of your event, which implements `EventInterface`. The events collected in an `AbstractAggregatedEvent` are not serialized, only the event that holds them is.

### Dispatching after the commit

Events can wait for the commit of the outermost transaction. The waiting is done by [`pierotto/symfony-core`](https://github.com/pierotto/symfony-core), which is needed only for this option:

```bash
composer require "pierotto/symfony-core:^2.16"
```

Register its `SymfonyCoreBundle` and turn the option on:

```yaml
# config/packages/domain_event.yaml
domain_event:
    dispatch_after_commit: true

# config/packages/doctrine.yaml
doctrine:
    dbal:
        wrapper_class: Pierotto\SymfonyCore\Infrastructure\Orm\Transaction\AfterCommitConnection
        # with several connections: connections.<name>.wrapper_class
```

Every connection used by an entity manager needs the wrapper. When it or the package is missing, the container does not build.

| | Off (default) | On |
|---|---|---|
| `flush()` without an outer transaction | right after the flush | the same |
| `flush()` inside a transaction | right after the flush, before the commit | after the commit of the outermost transaction, in the order of the flushes |
| rollback of the outermost transaction | already dispatched | discarded |
| rollback of an inner transaction | already dispatched | only events flushed in it are discarded |
| a listener throws | the caller of `flush()` gets the exception | it is logged as an error with the event and the ID, other events are dispatched, the caller never learns about it |

The locale and the time of an event are the same in both cases, a change of the locale between the flush and the commit does not matter.

Before you turn it on, check your synchronous listeners:

- They no longer run in the outer transaction and their exception never stops the caller, not even without one. A listener that validates or has to be saved together with the change does not belong here.
- They must not save with the entity manager. A failure is only logged, and the caller does not learn that its entities were detached. Send a message to a queue instead.
- Events wait only in memory. When the process dies right after the commit, they are lost. If your listener sends a message to a Messenger transport in the same database, keep the option off: the message is then saved in the same transaction as the change.

The rest, such as unsupported connections and tests that run inside a transaction, is described in [Work after the commit](https://github.com/pierotto/symfony-core#work-after-the-commit).

### When can the event be triggered?

- In **custom** situations, for example after changing the entity's name in a setter method
- In the `callPostPersistEvents` method – the event will be created after the entity is **persisted**
- In the `callPostUpdateEvents` method – the event will be created after the entity is **updated**
- In the `callPostRemoveEvents` method – the event will be created after the entity is **removed**

An event raised on an existing entity is dispatched only when Doctrine has something to update on that entity. If nothing but a related entity has changed, raise the event from the related entity.

### Event aggregation

In complex entity architectures, it can happen that multiple identical events are emitted for a single entity. For instance, consider an entity like `Product` that contains a collection of `Price` objects. When the price changes, a `PriceChangedEvent` is emitted. If multiple prices change for a product, an event is emitted for each `Price` entity. This can be resolved using event aggregation within a specific block of code.

To enable event aggregation for entities, you need to ensure the implementation of the `AggregatedEventInterface` interface and implement the `addAggregatedEvent` method. Then, wherever redundant events are emitted, you can manually aggregate them, using the `EventAggregatorInterface` service. In a controller, for example, you can do the following:

```php
use Pierotto\DomainEventBundle\Application\Publisher\EventAggregatorInterface;

$this->eventAggregatorInterface->aggregate(function () use ($product): void {
    $this->entityManager->persist($product);
    $this->entityManager->flush();
});
```

**The `aggregate` function consolidates multiple events of the same type into a single instance, which then holds all aggregated events.**

By implementing event aggregation, you can streamline your event-handling process, reduce redundancy, and improve the efficiency of your application, especially in cases where multiple events of the same type occur for a single entity.

## Development

The test suite needs a PostgreSQL database, so it is run inside Docker:

```bash
docker compose build
docker compose run --rm php composer update
docker compose run --rm php composer test
```

Static analysis and code style use the same container:

```bash
docker compose run --rm php composer phpstan
docker compose run --rm php composer cs-fix
```

## Upgrading from 8.x to 9.0

`AggregateRootInterface::getObjectId()` returns `?string` instead of `string|int|\Stringable|null`. Change the entities that return anything else, and keep `null` as `null`, a plain cast would turn it into an empty string:

```diff
-public function getObjectId(): ?int
+public function getObjectId(): ?string
 {
-    return $this->id;
+    return null === $this->id ? null : (string) $this->id;
 }
```

`DomainEvent::$id` is `?string` too, so convert the ID the same way if you create a `DomainEvent` yourself.

## Upgrading from 7.x to 8.0

The bundle class has moved, so that Symfony Flex can register it. Change it in `config/bundles.php`:

```diff
-Pierotto\DomainEventBundle\Infrastructure\Symfony\DomainEventBundle::class => ['all' => true],
+Pierotto\DomainEventBundle\DomainEventBundle::class => ['all' => true],
```

## Upgrading from 6.x to 7.0

7.0 only raises the platform requirements, the public API of the bundle is unchanged:

- PHP 8.1+ → PHP 8.5+
- Symfony 7.0+ → Symfony 8.1+
- Doctrine ORM 2.12/3.3 → Doctrine ORM 3.3+ (ORM 2 support has been dropped)
