<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\TestSuites\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pierotto\DomainEventBundle\Tests\Fixtures\Model\AggregateRootFirstInterface;
use Pierotto\DomainEventBundle\Tests\Fixtures\Model\AggregateRootLastInterface;

class AggregateRootInterfaceTest extends TestCase
{
    /**
     * @param class-string $interface
     */
    #[DataProvider('combinedInterfaces')]
    public function testItCombinesWithAnInterfaceReturningANullableString(string $interface): void
    {
        $returnType = new \ReflectionMethod($interface, 'getObjectId')->getReturnType();

        $this->assertSame('?string', (string) $returnType);
    }

    /**
     * @return iterable<string, array{class-string}>
     */
    public static function combinedInterfaces(): iterable
    {
        yield 'aggregate root first' => [AggregateRootFirstInterface::class];
        yield 'aggregate root last' => [AggregateRootLastInterface::class];
    }
}
