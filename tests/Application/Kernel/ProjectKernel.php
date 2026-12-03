<?php

declare(strict_types=1);

namespace OpenDxp\TestFoundation\Tests\Application\Kernel;

use OpenDxp\Kernel;
use Symfony\Component\DependencyInjection\ContainerBuilder;

abstract class ProjectKernel extends Kernel
{
    protected function build(ContainerBuilder $container): void
    {
        $container->setParameter('project.built', true);
    }
}
