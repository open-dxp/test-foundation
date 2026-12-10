<?php

declare(strict_types=1);

namespace OpenDxp\TestFoundation\Command;

use OpenDxp\TestFoundation\Application\EnvironmentFile;
use OpenDxp\TestFoundation\Application\ProcessRunner;
use OpenDxp\TestFoundation\Application\ProjectDefinitions;
use OpenDxp\TestFoundation\Application\TestApplication;
use OpenDxp\TestFoundation\Dto\DatabaseConnection;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Process\Process;

#[AsCommand(
    name: 'install',
    description: 'Installs OpenDXP, its bundles and the data object classes into the application.',
)]
final class InstallCommand extends Command
{
    private const string ADMIN_USERNAME = 'admin';
    private const string ADMIN_PASSWORD = 'testtesttest';

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $filesystem = new Filesystem();
        $workingDirectory = TestApplication::workingDirectory();

        // Symfony's runtime does not start without a .env, and a project keeps its own out of the repository.
        if (!$filesystem->exists(Path::join($workingDirectory, '.env'))) {
            EnvironmentFile::writeFromTemplate($workingDirectory);
        }

        $application = TestApplication::fromWorkingDirectory();
        $runner = new ProcessRunner($output, $application->directory);
        $database = DatabaseConnection::fromUrl($_SERVER['DATABASE_URL'] ?? '');

        // Without debug, a command does not compile the container again after a bundle install changed the configuration.
        $environment = [...$application->consoleEnvironment(), 'APP_DEBUG' => '0'];

        // The installers write the definitions they ship over the ones a project changed.
        $projectDefinitions = $application->isProject() ? ProjectDefinitions::capture($application->directory) : null;

        $output->writeln('Installing OpenDXP');
        $runner->mustRun($application->vendorBinaryCommand(
            'opendxp-install',
            '--mysql-host-socket=' . $database->host,
            '--mysql-port=' . $database->port,
            '--mysql-username=' . $database->user,
            '--mysql-password=' . $database->password,
            '--mysql-database=' . $database->database,
            '--admin-username=' . self::ADMIN_USERNAME,
            '--admin-password=' . self::ADMIN_PASSWORD,
            '--skip-database-config',
            '--no-interaction',
        ), $environment);

        // An uninstalled bundle creates its tables inside the first test that needs them, and that DDL ends the
        // transaction of the test. A bundle can become installable only once another one is installed, so the list
        // is asked again after each round.
        $installed = [];

        while ($bundles = array_diff($this->findUninstalledBundles($application, $environment), $installed)) {
            foreach ($bundles as $bundle) {
                $output->writeln('Installing ' . $bundle);
                $runner->mustRun(
                    $application->consoleCommand('opendxp:bundle:install', $bundle, '--no-post-change-commands'),
                    $environment,
                );
                $installed[] = $bundle;
            }
        }

        $projectDefinitions?->restore();

        // An installer that skips parent::install() leaves its bundle installable, and one that does not mark its
        // migrations leaves them to run on top of the state it already built.
        $notMarked = $this->findUninstalledBundles($application, $environment);

        if ($notMarked !== []) {
            throw new RuntimeException(sprintf(
                '%s ran its installer but is not marked as installed.',
                implode(', ', $notMarked),
            ));
        }

        $runner->mustRun($application->consoleCommand('assets:install', 'public', '--symlink', '--relative', '-q'), $environment);

        $classDefinitions = Path::join($application->directory, 'var/classes');
        $hasClasses = $filesystem->exists($classDefinitions) && Finder::create()->files()->in($classDefinitions)->depth(0)->name('definition_*.php')->hasResults();

        if ($hasClasses) {
            $output->writeln('Creating the data object classes');
            $runner->mustRun(
                $application->consoleCommand('opendxp:deployment:classes-rebuild', '--create-classes', '-n', '-q'),
                $environment,
            );
        }

        $bundles = $this->loadBundles($application, $environment);
        $migrationNamespaces = [];

        foreach ($application->migrationNamespacesOfPackageUnderTest() as $namespace) {
            if (!$this->isMarkedByInstaller($namespace, $bundles)) {
                $migrationNamespaces[] = $namespace;

                continue;
            }

            try {
                $runner->mustRun($application->consoleCommand(
                    'doctrine:migrations:up-to-date',
                    sprintf('--prefix=%s\\', $namespace),
                ), $environment);
            } catch (RuntimeException) {
                throw new RuntimeException(sprintf(
                    'The installation leaves migrations of %s to run. '
                    . 'The installer calls markMigrationsAsExecuted() in install().',
                    $namespace,
                ));
            }
        }

        // No installer marks the migrations of the application or of a bundle without an installer.
        // They often load data objects, so they run after the classes exist.
        $migrationPaths = $this->findMigrationPaths($application, $environment);

        $migrationNamespaces = [
            ...$migrationNamespaces,
            ...$application->migrationNamespacesOfApplication($migrationPaths),
        ];

        foreach ($migrationNamespaces as $namespace) {
            $output->writeln('Running the migrations of ' . $namespace);
            $runner->mustRun($application->consoleCommand(
                'doctrine:migrations:migrate',
                sprintf('--prefix=%s\\', $namespace),
                '--allow-no-migration',
                '-n',
            ), $environment);
        }

        $output->writeln('Warming the cache');
        $runner->mustRun($application->consoleCommand('cache:warmup', '-q'), [...$environment, 'APP_DEBUG' => '1']);

        return self::SUCCESS;
    }

    /**
     * @param array<string, string> $environment
     *
     * @return list<string>
     */
    private function findUninstalledBundles(TestApplication $application, array $environment): array
    {
        $uninstalled = [];

        foreach ($this->loadBundles($application, $environment) as $bundle) {
            if ($bundle['Enabled'] && $bundle['Installable'] && !$bundle['Installed']) {
                $uninstalled[] = $bundle['Bundle'];
            }
        }

        return $uninstalled;
    }

    /**
     * @param array<string, string> $environment
     *
     * @return list<array{Bundle: string, Enabled: bool, Installed: bool, Installable: bool, Uninstallable: bool}>
     */
    private function loadBundles(TestApplication $application, array $environment): array
    {
        $bundleList = new Process(
            $application->consoleCommand('opendxp:bundle:list', '--json', '--fully-qualified-classnames'),
            $application->directory,
            $environment,
        );
        $bundleList->mustRun();

        return json_decode($bundleList->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param list<array{Bundle: string, Installable: bool, Uninstallable: bool}> $bundles
     */
    private function isMarkedByInstaller(string $migrationNamespace, array $bundles): bool
    {
        foreach ($bundles as $bundle) {
            $bundleNamespace = substr($bundle['Bundle'], 0, (int) strrpos($bundle['Bundle'], '\\'));

            if (str_starts_with($migrationNamespace, $bundleNamespace . '\\')) {
                return $bundle['Installable'] || $bundle['Uninstallable'];
            }
        }

        return true;
    }

    /**
     * @param array<string, string> $environment
     *
     * @return array<string, string>
     */
    private function findMigrationPaths(TestApplication $application, array $environment): array
    {
        $configuration = new Process(
            $application->consoleCommand('debug:config', 'doctrine_migrations', '--format=json'),
            $application->directory,
            $environment,
        );

        $configuration->mustRun();

        $configured = json_decode($configuration->getOutput(), true, flags: JSON_THROW_ON_ERROR);

        return $configured['doctrine_migrations']['migrations_paths'];
    }
}
