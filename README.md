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

class Page extends \Pierotto\DomainEventBundle\Domain\Entity\AggregateRoot
{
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
