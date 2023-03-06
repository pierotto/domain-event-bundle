<?php declare(strict_types = 1);

namespace Pierotto\DomainEventBundle\Event;

class EmittedDomainEvent extends \Symfony\Contracts\EventDispatcher\Event
{

	public const NAME = 'emitted.domain.event';


	/**
	 * @param array<mixed> $properties
	 * @param array<mixed> $data
	 */
	public function __construct(
		private readonly ?int $id,
		private readonly string $eventName,
		private readonly \DateTimeImmutable $occurredOn,
		private readonly string $locale,
		private readonly array $properties,
		private readonly array $data
	)
	{
	}


	public function getId(): ?int
	{
		return $this->id;
	}


	public function getEventName(): string
	{
		return $this->eventName;
	}


	public function getOccurredOn(): \DateTimeImmutable
	{
		return $this->occurredOn;
	}


	public function getLocale(): string
	{
		return $this->locale;
	}


	/**
	 * @return array<mixed>
	 */
	public function getProperties(): array
	{
		return $this->properties;
	}


	/**
	 * @return array<mixed>
	 */
	public function getData(): array
	{
		return $this->data;
	}


	/**
	 * @internal
	 */
	public function getHash(): string
	{
		return \sha1(
			\serialize([
				$this->id,
				$this->eventName,
				$this->data,
			])
		);
	}

}
