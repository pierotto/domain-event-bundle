<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle;

use Pierotto\DomainEventBundle\DependencyInjection\AfterCommitRequirementsPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class DomainEventBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new AfterCommitRequirementsPass());
    }
}
