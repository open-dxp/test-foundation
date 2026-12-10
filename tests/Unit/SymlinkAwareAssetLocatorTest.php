<?php

declare(strict_types=1);

namespace OpenDxp\TestFoundation\Tests\Unit;

use OpenDxp\TestFoundation\SymlinkAwareAssetLocator;
use Symfony\Component\Filesystem\Filesystem;

beforeEach(function () {
    $this->directory = sprintf('%s/symlink-aware-asset-locator-%s', sys_get_temp_dir(), bin2hex(random_bytes(4)));
});

afterEach(function () {
    (new Filesystem())->remove($this->directory);
});

it('serves an asset behind a symlink out of the public directory', function () {
    $filesystem = new Filesystem();
    $locator = new SymlinkAwareAssetLocator(sprintf('%s/public', $this->directory));

    $filesystem->dumpFile(sprintf('%s/bundle/public/admin.css', $this->directory), 'body {}');
    $filesystem->symlink(
        sprintf('%s/bundle/public', $this->directory),
        sprintf('%s/public/bundles/admin', $this->directory),
    );

    $asset = $locator->locate('/bundles/admin/admin.css?v=1');

    expect($asset)->getContentType()->toBe('text/css');
});

it('serves nothing outside the public directory', function () {
    $locator = new SymlinkAwareAssetLocator(sprintf('%s/public', $this->directory));

    (new Filesystem())->dumpFile(sprintf('%s/secret.txt', $this->directory), 'secret');

    $asset = $locator->locate('/../secret.txt');

    expect($asset)->toBeNull();
});
