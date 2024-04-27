<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Domain\Event;

use Symfony\Contracts\EventDispatcher\Event;

class EmittedDomainEvent extends Event
{
    public const NAME = 'emitted.domain.event';

    public function __construct(
        private readonly string|null $objectId,
        private readonly EventInterface $event,
        private readonly \DateTimeImmutable $occurredOn,
        private readonly string $locale,
    ) {
    }

    public function getObjectId(): string|null
    {
        return $this->objectId;
    }

    public function getEvent(): EventInterface
    {
        return $this->event;
    }

    public function getOccurredOn(): \DateTimeImmutable
    {
        return $this->occurredOn;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }
}
