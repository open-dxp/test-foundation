<?php

declare(strict_types=1);

namespace OpenDxp\TestFoundation\Tests\Feature;

use OpenDxp\Test\Factory\DocumentPageFactory;
use OpenDxp\Test\Factory\UserFactory;
use OpenDxp\TestFoundation\Browser;
use OpenDxp\TestFoundation\Tests\Application\Controller\PageController;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

it('shows an unpublished page in the preview of the user it acts as', function () {
    $path = DocumentPageFactory::new()
        ->withController(PageController::class, 'formAction')
        ->unpublished()
        ->create()
        ->getFullPath();
    $admin = UserFactory::new()
        ->admin()
        ->create();

    Browser::actingAs($admin)
        ->visit($path . '?opendxp_preview=1')
        ->assertSuccessful();
});

it('gives a second user it acts as a session of their own', function () {
    $sessionIds = [];
    $readSessionId = function (SessionInterface $session) use (&$sessionIds): void {
        $sessionIds[] = $session->getId();
    };

    Browser::actingAs(UserFactory::new()->admin()->create())->use($readSessionId);
    Browser::actingAs(UserFactory::new()->admin()->create())->use($readSessionId);

    expect($sessionIds[1])->not->toBe($sessionIds[0]);
});

it('logs a user in after the application has started a session', function () {
    Browser::visit('/admin')->assertSee('Forgot your password?');

    Browser::actingAs(UserFactory::new()->admin()->create())
        ->visit('/admin')
        ->assertNotSee('Forgot your password?');
});
