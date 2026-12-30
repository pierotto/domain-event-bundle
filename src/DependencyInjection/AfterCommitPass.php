<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\DependencyInjection;

use Pierotto\DomainEventBundle\Infrastructure\Event\AfterCommitDispatcher;
use Pierotto\SymfonyCore\Domain\Transaction\AfterCommitInterface;
use Pierotto\SymfonyCore\Infrastructure\Orm\Transaction\AfterCommitConnection;
use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\DependencyInjection\Reference;

class AfterCommitPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(AfterCommitDispatcher::class)) {
            return;
        }

        if (!$container->has(AfterCommitInterface::class)) {
            throw new LogicException('"domain_event.dispatch_after_commit" needs SymfonyCoreBundle. Run composer require "pierotto/symfony-core:^2.16" and register the bundle.');
        }

        /** @var array<string, string> $connectionIds */
        $connectionIds = $container->getParameter('doctrine.connections');
        /** @var array<string, string> $entityManagerIds */
        $entityManagerIds = $container->hasParameter('doctrine.entity_managers') ? $container->getParameter('doctrine.entity_managers') : [];
        $connections = [];
        foreach ($entityManagerIds as $entityManagerId) {
            $connectionId = (string) $container->findDefinition($entityManagerId)->getArgument(0);
            $params = $container->findDefinition($connectionId)->getArgument(0);

            // Otherwise a missing wrapper would show up only in a flush that has already saved its changes.
            if (AfterCommitConnection::class !== \ltrim((string) $container->getParameterBag()->resolveValue($params['wrapperClass'] ?? ''), '\\')) {
                throw new LogicException(\sprintf('"domain_event.dispatch_after_commit" needs "wrapper_class: %s" in the configuration of the connection "%s", which an entity manager uses.', AfterCommitConnection::class, $connectionId));
            }

            // Creating a connection may connect to its server, an unrelated one must not fail a flush.
            $connections[\array_search($connectionId, $connectionIds, true)] = new Reference($connectionId, ContainerInterface::IGNORE_ON_UNINITIALIZED_REFERENCE);
        }

        $container->getDefinition(AfterCommitDispatcher::class)->setArgument('$connections', new IteratorArgument($connections));
    }
}
