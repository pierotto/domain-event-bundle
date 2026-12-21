<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\TestSuites\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pierotto\DomainEventBundle\Domain\Event\EventInterface;
use Pierotto\DomainEventBundle\Infrastructure\Serializer\EventInterfaceNormalizer;
use Pierotto\DomainEventBundle\Tests\Event\ProductCreatedEvent;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Exception\UnexpectedValueException;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;

class EventInterfaceNormalizerTest extends TestCase
{
    private Serializer $serializer;

    protected function setUp(): void
    {
        $this->serializer = new Serializer(
            [new EventInterfaceNormalizer(), new ObjectNormalizer()],
            [new JsonEncoder()],
        );
    }

    public function testItRestoresTheOriginalEventClass(): void
    {
        $json = $this->serializer->serialize(new ProductCreatedEvent(), 'json');

        $this->assertInstanceOf(
            ProductCreatedEvent::class,
            $this->serializer->deserialize($json, EventInterface::class, 'json'),
        );
    }

    #[DataProvider('invalidPayloads')]
    public function testItRejectsPayloadWithoutEventClass(string $json): void
    {
        $this->expectException(UnexpectedValueException::class);

        $this->serializer->deserialize($json, EventInterface::class, 'json');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidPayloads(): iterable
    {
        yield 'missing class' => ['{"data":{}}'];
        yield 'class is not a string' => ['{"__class":["foo"],"data":{}}'];
        yield 'unknown class' => ['{"__class":"Unknown\\\\Event","data":{}}'];
        yield 'class is not an event' => ['{"__class":"ArrayObject","data":{}}'];
        yield 'event interface itself' => [\json_encode(['__class' => EventInterface::class], \JSON_THROW_ON_ERROR)];
        yield 'payload is not an object' => ['"foo"'];
    }
}
