<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests;

use DAMA\DoctrineTestBundle\DAMADoctrineTestBundle;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Pierotto\DomainEventBundle\Infrastructure\Symfony\DomainEventBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Zenstruck\Foundry\ZenstruckFoundryBundle;

class Kernel extends BaseKernel
{
    public function registerBundles(): iterable
    {
        return [
            new FrameworkBundle(),
            new DoctrineBundle(),
            new DAMADoctrineTestBundle(),
            new ZenstruckFoundryBundle(),
            new DomainEventBundle(),
        ];
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load($this->getProjectDir() . '/tests/config/packages/*.yaml', 'glob');
        $loader->load($this->getProjectDir() . '/tests/config/services.yaml');
    }
}
