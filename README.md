# Domain event bundle
An extension for Symfony, enabling the use of domain events, triggered after specific changes.

## Requirements

- PHP 8.1 or higher
- Symfony 7.0 or higher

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
    Pierotto\DomainEventBundle\Infrastructure\Symfony\DomainEventBundle::class => ['all' => true],
];
```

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

    public function getName(): string
    {
        return 'page.name_changed';
    }
}
```

Each event must implement the `EventInterface` and provide a unique name via the `getName()` method.

### Aggregating domain events

```php
<?php

namespace MyProject\Event;

use Pierotto\DomainEventBundle\Domain\Event\AbstractAggregatedEvent;

final class PageNameChangedEvent extends AbstractAggregatedEvent
{
    public function __construct(public readonly string $name) {}

    public function getName(): string
    {
        return 'page.name_changed';
    }
}
```

To enable aggregation for a domain event, extend `AbstractAggregatedEvent`.  
Events will be aggregated by their class and the ID of the entity the event was raised on.  
This allows combining multiple similar events into a single aggregated event during dispatch.

The event information is collected into an `EmittedDomainEvent`, which contains the entity’s changeset. The EmittedDomainEvent is dispatched at the end of the transaction once your entity has been flushed and all the changes are projected into the database.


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

After the transaction is completed, a new `EmittedDomainEvent` event is dispatched for each created event. This event contains the id of the entity for which the event was raised and the original event.

The package does not include further processing of the event. The event can be processed arbitrarily, e.g. by queuing it with RabbitMQ. For possible serialization, the package contains a normalizer and a denormalizer, which is responsible for the correct storage of your event, which implements `EventInterface`.

### When can the event be triggered?

- In **custom** situations, for example after changing the entity's name in a setter method
- In the `callPostPersistEvents` method – the event will be created after the entity is **persisted**
- In the `callPostUpdateEvents` method – the event will be created after the entity is **updated**
- In the `callPostRemoveEvents` method – the event will be created after the entity is **removed**

### Event aggregation

In complex entity architectures, it can happen that multiple identical events are emitted for a single entity. For instance, consider an entity like `Product` that contains a collection of `Price` objects. When the price changes, a `PriceChangedEvent` is emitted. If multiple prices change for a product, an event is emitted for each `Price` entity. This can be resolved using event aggregation within a specific block of code.

To enable event aggregation for entities, you need to ensure the implementation of the `AggregatedEventInterface` interface and implement the `addAggregatedEvent` method. Then, wherever redundant events are emitted, you can manually aggregate them, typically using the `EventPublisher` service. In a controller, for example, you can do the following:

```php
use Pierotto\DomainEventBundle\Application\Publisher\EventAggregatorInterface;

$this->eventAggregatorInterface->aggregate(function () use ($product): void {
    $this->entityManager->persist($product);
    $this->entityManager->flush();
});
```

**The `aggregate` function consolidates multiple events of the same type into a single instance, which then holds all aggregated events.**

By implementing event aggregation, you can streamline your event-handling process, reduce redundancy, and improve the efficiency of your application, especially in cases where multiple events of the same type occur for a single entity.
