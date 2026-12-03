<?php

declare(strict_types=1);

namespace OpenDxp\TestFoundation\Tests\Unit\Kernel;

use OpenDxp\TestFoundation\Tests\Application\Kernel\ProjectTestKernel;
use Symfony\Component\DependencyInjection\ContainerBuilder;

it('builds the container of the project kernel', function () {
    $container = new ContainerBuilder();
    $kernel = new ProjectTestKernel('test', false);

    (fn () => $this->build($container))->call($kernel);

    expect($container->hasParameter('project.built'))->toBeTrue();
});
