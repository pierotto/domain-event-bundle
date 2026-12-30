<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('domain_event');
        $treeBuilder->getRootNode()
            ->children()
                ->booleanNode('dispatch_after_commit')
                    ->info('Dispatch events after the commit of the outermost transaction instead of right after the flush. Needs pierotto/symfony-core and its AfterCommitConnection.')
                    ->defaultFalse()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
