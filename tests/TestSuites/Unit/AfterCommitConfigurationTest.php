<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\TestSuites\Unit;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pierotto\DomainEventBundle\DomainEventBundle;
use Pierotto\SymfonyCore\Infrastructure\Orm\Transaction\AfterCommitConnection;
use Pierotto\SymfonyCore\SymfonyCoreBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;

class AfterCommitConfigurationTest extends TestCase
{
    /**
     * @param array<string, array<string, string>> $connections
     */
    #[DataProvider('incompleteConfigurations')]
    public function testItNamesWhatIsMissing(bool $hasSymfonyCore, array $connections, string $expectedMessage): void
    {
        $kernel = new class($hasSymfonyCore, $connections) extends Kernel {
            /**
             * @param array<string, array<string, string>> $connections
             */
            public function __construct(private readonly bool $hasSymfonyCore, private readonly array $connections)
            {
                parent::__construct('incomplete', true);
            }

            public function registerBundles(): iterable
            {
                yield new FrameworkBundle();
                yield new DoctrineBundle();
                yield new DomainEventBundle();

                if ($this->hasSymfonyCore) {
                    yield new SymfonyCoreBundle();
                }
            }

            public function registerContainerConfiguration(LoaderInterface $loader): void
            {
                $loader->load(function (ContainerBuilder $container): void {
                    $connections = [];
                    $entityManagers = [];
                    foreach ($this->connections as $name => $connection) {
                        $connections[$name] = ['url' => 'pgsql://test@localhost/test', ...$connection];
                        $entityManagers[$name] = ['connection' => $name];
                    }

                    $container->loadFromExtension('framework', ['secret' => 'test']);
                    $container->loadFromExtension('doctrine', [
                        'dbal' => ['connections' => $connections],
                        'orm' => ['entity_managers' => $entityManagers],
                    ]);
                    $container->loadFromExtension('domain_event', ['dispatch_after_commit' => true]);
                });
            }
        };

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage($expectedMessage);

        $kernel->boot();
    }

    /**
     * @return iterable<string, array{bool, array<string, array<string, string>>, string}>
     */
    public static function incompleteConfigurations(): iterable
    {
        $wrapped = ['wrapper_class' => AfterCommitConnection::class];

        yield 'package' => [false, ['default' => $wrapped], 'composer require "pierotto/symfony-core:^2.16"'];
        yield 'wrapper of the only connection' => [true, ['default' => []], '"doctrine.dbal.default_connection"'];
        yield 'wrapper of the connection of another entity manager' => [true, ['default' => $wrapped, 'other' => []], '"doctrine.dbal.other_connection"'];
    }
}
