<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Application\Event;

use Pierotto\DomainEventBundle\Domain\Event\EventInterface;
use Symfony\Contracts\EventDispatcher\Event;

class EmittedDomainEvent extends Event
{
    public function __construct(
        private readonly ?string $objectId,
        private readonly EventInterface $event,
        private readonly \DateTimeImmutable $occurredOn,
        private readonly string $locale,
    ) {
    }

    public function getObjectId(): ?string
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
