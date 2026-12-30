<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests;

use DAMA\DoctrineTestBundle\DAMADoctrineTestBundle;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Pierotto\DomainEventBundle\DomainEventBundle;
use Pierotto\SymfonyCore\SymfonyCoreBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Zenstruck\Foundry\ZenstruckFoundryBundle;

class Kernel extends BaseKernel
{
    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new DoctrineBundle();
        yield new DAMADoctrineTestBundle();
        yield new ZenstruckFoundryBundle();
        yield new DomainEventBundle();

        if ('after_commit' === $this->environment) {
            yield new SymfonyCoreBundle();
        }
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load($this->getProjectDir() . '/tests/config/packages/*.yaml', 'glob');

        if ('after_commit' === $this->environment) {
            $loader->load($this->getProjectDir() . '/tests/config/packages/after_commit/*.yaml', 'glob');
        }

        $loader->load($this->getProjectDir() . '/tests/config/services.yaml');
    }
}
