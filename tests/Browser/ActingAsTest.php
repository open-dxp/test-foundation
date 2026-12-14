<?php

declare(strict_types=1);

namespace OpenDxp\TestFoundation\Tests\Browser;

use OpenDxp\Test\Factory\DocumentPageFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;
use OpenDxp\TestFoundation\Tests\Application\Controller\PageController;

it('shows an unpublished page in the browser preview of the user it acts as', function () {
    $path = DocumentPageFactory::new()
        ->withController(PageController::class, 'formAction')
        ->unpublished()
        ->create()
        ->getFullPath();
    $admin = UserFactory::new()
        ->admin()
        ->create();

    Browser::playwrightActingAs($admin)
        ->visit($path . '?opendxp_preview=1')
        ->assertSee('As it stands in your passport');
});
