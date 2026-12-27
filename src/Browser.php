<?php

declare(strict_types=1);

namespace OpenDxp\TestFoundation;

use OpenDxp\Model\User;
use OpenDxp\Security\User\User as SecurityUser;
use Closure;
use LogicException;
use Symfony\Bundle\FrameworkBundle\KernelBrowser as Client;
use Symfony\Component\BrowserKit\CookieJar;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken;
use Zenstruck\Browser\KernelBrowser;
use Zenstruck\Browser\PlaywrightBrowser;

final class Browser
{
    private static ?Closure $playwright = null;

    private static ?Client $client = null;

    public static function visit(string $uri): KernelBrowser
    {
        return self::start()->visit($uri);
    }

    public static function actingAs(User $user): KernelBrowser
    {
        return self::start()->use(
            fn (SessionInterface $session, CookieJar $cookies) => self::setAdminToken($session, $cookies, $user),
        );
    }

    public static function playwrightActingAs(User $user): PlaywrightBrowser
    {
        return self::playwright()->use(
            fn (SessionInterface $session, CookieJar $cookies) => self::setAdminToken($session, $cookies, $user),
        );
    }

    /**
     * @internal the browser test case hands its factory over when it starts
     */
    public static function setPlaywrightFactory(Closure $factory): void
    {
        self::$playwright = $factory;
    }

    public static function playwright(): PlaywrightBrowser
    {
        return (self::$playwright ?? throw new LogicException(
            'No browser available. A test driving one must extend ' . BrowserTestCase::class . '.'
        ))();
    }

    /**
     * @internal the test case gives every test a browser of its own
     */
    public static function reset(): void
    {
        self::$client = null;
    }

    public static function start(): KernelBrowser
    {
        // Symfony hands out a new client for every call, and only a client that has already sent
        // something reboots the kernel between requests.
        self::$client ??= Container::testClient();

        return new KernelBrowser(self::$client);
    }

    private static function setAdminToken(SessionInterface $session, CookieJar $cookies, User $user): void
    {
        $securityUser = new SecurityUser($user);
        $token = new PostAuthenticationToken($securityUser, Admin::FIREWALL, $securityUser->getRoles());

        // A backend login migrates the session, so a second user never takes over the session of the first.
        $session->migrate(true);
        $session->set('_security_' . Admin::FIREWALL, serialize($token));

        // The cookie of the application has a domain, so it would win over the cookie of the new session.
        foreach ($cookies->all() as $cookie) {
            if ($cookie->getName() === $session->getName()) {
                $cookies->expire($cookie->getName(), $cookie->getPath(), $cookie->getDomain());
            }
        }
    }
}
