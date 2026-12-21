<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Infrastructure\Symfony\DependencyInjection;

use Pierotto\DomainEventBundle\Application\Publisher\EventAggregatorInterface;
use Pierotto\DomainEventBundle\Infrastructure\Event\EventAggregator;
use Pierotto\DomainEventBundle\Infrastructure\Event\EventPublisher;
use Pierotto\DomainEventBundle\Infrastructure\EventListener\DomainEventListener;
use Pierotto\DomainEventBundle\Infrastructure\Http\Request\LocaleContext;
use Pierotto\DomainEventBundle\Infrastructure\Serializer\EventInterfaceNormalizer;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class DomainEventExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $container->register(DomainEventListener::class)
            ->setArgument('$localeContext', new Reference(LocaleContext::class))
            ->setArgument('$eventDispatcher', new Reference(EventDispatcherInterface::class))
            ->setArgument('$eventPublisher', new Reference(EventPublisher::class))
            ->addTag('doctrine.event_listener', ['event' => 'postPersist'])
            ->addTag('doctrine.event_listener', ['event' => 'preRemove'])
            ->addTag('doctrine.event_listener', ['event' => 'postUpdate'])
            ->addTag('doctrine.event_listener', ['event' => 'postFlush'])
            ->addTag('doctrine.event_listener', ['event' => 'onClear']);

        $container->register(EventAggregatorInterface::class, EventAggregator::class)
            ->setArgument('$eventPublisher', new Reference(EventPublisher::class))
            ->setPublic(true);

        $container->register(EventInterfaceNormalizer::class)
            ->addTag('serializer.normalizer');

        $container->register(EventPublisher::class);

        $container->register(LocaleContext::class)
            ->setArgument('$requestStack', new Reference('request_stack'))
            ->setArgument('$fallbackLocale', '%kernel.default_locale%');
    }
}
