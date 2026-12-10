<?php

declare(strict_types=1);

namespace OpenDxp\TestFoundation;

use Playwright\Symfony\Client\Interception\AssetFile;
use Playwright\Symfony\Client\Interception\AssetLocatorInterface;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Mime\MimeTypes;

/**
 * @internal
 */
final readonly class SymlinkAwareAssetLocator implements AssetLocatorInterface
{
    public function __construct(private string $publicDirectory)
    {
    }

    public function locate(string $requestPath): ?AssetFile
    {
        $path = parse_url($requestPath, PHP_URL_PATH);

        if (!is_string($path) || str_contains($path, '..')) {
            return null;
        }

        $file = Path::join($this->publicDirectory, $path);

        if (!is_file($file)) {
            return null;
        }

        $types = MimeTypes::getDefault()->getMimeTypes(Path::getExtension($file, forceLowerCase: true));

        return new AssetFile(
            $file,
            filemtime($file) ?: null,
            filesize($file) ?: null,
            $types[0] ?? 'application/octet-stream',
        );
    }
}
