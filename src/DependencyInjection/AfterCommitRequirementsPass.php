<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\DependencyInjection;

use Pierotto\DomainEventBundle\Infrastructure\Event\AfterCommitDispatcher;
use Pierotto\SymfonyCore\Domain\Transaction\AfterCommitInterface;
use Pierotto\SymfonyCore\Infrastructure\Orm\Transaction\AfterCommitConnection;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\LogicException;

/**
 * Without this check a missing wrapper would show up only in a flush that has already saved its changes.
 */
class AfterCommitRequirementsPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(AfterCommitDispatcher::class)) {
            return;
        }

        if (!$container->has(AfterCommitInterface::class)) {
            throw new LogicException('"domain_event.dispatch_after_commit" needs SymfonyCoreBundle. Run composer require "pierotto/symfony-core:^2.16" and register the bundle.');
        }

        /** @var array<string, string> $entityManagers */
        $entityManagers = $container->hasParameter('doctrine.entity_managers') ? $container->getParameter('doctrine.entity_managers') : [];
        foreach ($entityManagers as $entityManagerId) {
            $connectionId = (string) $container->findDefinition($entityManagerId)->getArgument(0);
            $params = $container->findDefinition($connectionId)->getArgument(0);

            if (AfterCommitConnection::class !== \ltrim((string) $container->getParameterBag()->resolveValue($params['wrapperClass'] ?? ''), '\\')) {
                throw new LogicException(\sprintf('"domain_event.dispatch_after_commit" needs "wrapper_class: %s" in the configuration of the connection "%s", which an entity manager uses.', AfterCommitConnection::class, $connectionId));
            }
        }
    }
}
