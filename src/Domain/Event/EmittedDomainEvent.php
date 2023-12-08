<?php declare(strict_types = 1);

namespace Pierotto\DomainEventBundle\Domain\Event;

class EmittedDomainEvent extends \Symfony\Contracts\EventDispatcher\Event
{

	public const NAME = 'emitted.domain.event';


	public function __construct(
		private readonly null|int|string $id,
		private readonly \Pierotto\DomainEventBundle\Domain\Event\EventInterface $event,
		private readonly \DateTimeImmutable $occurredOn,
		private readonly string $locale,
	)
	{
	}


	public function getId(): null|int|string
	{
		return $this->id;
	}


	public function getEvent(): \Pierotto\DomainEventBundle\Domain\Event\EventInterface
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
