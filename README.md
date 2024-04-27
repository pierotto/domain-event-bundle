# Domain event bundle
An extension for Symfony, enabling the use of domain events, triggered after specific changes.

## About

The DomainEventBundle allows to attach events to entities and dispatch them to event listeners only when the transaction of the entity was successfully executed.

## Installation

Require the bundle and its dependencies with composer:

`$ composer require pierotto/domain-event-bundle`

Register the bundle:

```php
// app/AppKernel.php
public function registerBundles(): array
{
    $bundles = [
        new \Pierotto\DomainEventBundle\DomainEventBundle(),
    ];
}
```

## Usage

To use the domain event system, extend your entity with AggregateRoot. 
To raise a domain event from your entity, use the `raise` method. 
This method expects an entity reference (self or another entity with AggregateRoot 
parent) and an event class that implements `EventInterface`. The object representing the event can contain any additional data in the constructor.

```php
<?php
namespace MyProject\Entity;

class Page implements \Pierotto\DomainEventBundle\Domain\Event\AggregatedEventInterface
{
    use \Pierotto\DomainEventBundle\Domain\Entity\AggregateRoot;

    public function setName(string $name): void
    {
        $this->name = $name;
        $this->raise($this, new PageNameChangedEvent());
    }
}
```

The event information are collected into EmittedDomainEvent which contains 
entity changeset. The EmittedDomainEvent is dispatched at the end of 
transaction once your entity has been flushed and all the changes are 
projected into database.


### Listening to domain events using a subscriber

```php
<?php
namespace MyProject\Event\Subscriber;

class EmittedDomainEventSubscriber implements \Symfony\Component\EventDispatcher\EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            \Pierotto\DomainEventBundle\Domain\Event\EmittedDomainEvent::NAME => 'onEmittedDomainEvent',
        ];
    }
}
```

After the transaction is completed, a new `EmittedDomainEvent` event is dispatched for each created event. This event contains the id of the entity for which the event was raised and the original event.

The package does not include further processing of the event. The event can be processed arbitrarily, e.g. by queuing it with RabbitMQ. For possible serialization, the package contains a normalizer and a denormalizer, which is responsible for the correct storage of your event, which implements `EventInterface`.

### When can the event be triggered?

- in **custom** situation, for example after change entity name in set method
- create event in `callPostUpdateEvents` method - event will be created after entity **update**
- create event in `callPostPersistEvents` method - event will be created after entity **create**
- create event in `callPostRemoveEvents` method - event will be created after entity **remove**

### Event aggregation

In complex entity architectures, it can happen that multiple identical events are 
emitted for a single entity. For instance, consider an entity 
like `Product` that contains a collection of `Price` objects. When the 
price changes, a `PriceChangedEvent` is emitted. If multiple prices change for a 
product, an event is emitted for each `Price` entity. The solution to this 
issue is event aggregation within a specific block of code.

To enable event aggregation for entities, you need to ensure the 
implementation of the `AggregatedEventInterface` interface and implement the
`addAggregatedEvent` method. Then, at the point where redundant events are being 
emitted, manual aggregation is performed, typically using 
the `EventPublisher` service. In a controller, for example, you can do the following:

```php
$this->eventPublisher->aggregate(function () use ($product): void {
    $this->entityManager->persist($product);
    $this->entityManager->flush();
});
```

**The aggregate function ensures the consolidation of events of the same type into a single event instance. This aggregated event contains all other events of the same type. 
The aggregation process concludes when the Doctrine postFlush event is triggered.**

By implementing event aggregation, you can streamline 
your event-handling process, reduce redundancy, and improve the 
efficiency of your application, especially in cases where multiple 
events of the same type occur for a single entity.
