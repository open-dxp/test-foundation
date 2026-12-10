<?php

declare(strict_types=1);

namespace OpenDxp\TestFoundation;

use Closure;
use DAMA\DoctrineTestBundle\Doctrine\DBAL\StaticDriver;
use LogicException;
use OpenDxp\Cache\RuntimeCache;
use OpenDxp\Db;
use Spatie\Fork\Fork;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\HttpKernel\RebootableInterface;

final class Concurrency
{
    /**
     * Runs the closures in parallel processes and returns their results in the order of the closures.
     * Each process starts like a new request with its own kernel, database connection and session.
     *
     * @return list<mixed>
     */
    public static function run(Closure ...$closures): array
    {
        // DAMA keeps one static connection while it rolls back tests. All processes would share it.
        if (StaticDriver::isKeepStaticConnections()) {
            throw new LogicException('Concurrency::run() needs a test that extends WithoutRollbackTestCase.');
        }

        $results = Fork::new()
            ->before(
                child: self::startRequest(...),
                // A child process that reboots its kernel also closes the connection it shares with the test.
                parent: static fn () => Db::get()->close(),
            )
            ->run(...$closures);

        // Fork collects the results in the order in which the processes finish.
        ksort($results);

        return array_values($results);
    }

    private static function startRequest(): void
    {
        RuntimeCache::clear();

        $kernel = Container::get(KernelInterface::class);
        assert($kernel instanceof RebootableInterface);
        $kernel->reboot(null);
    }
}
