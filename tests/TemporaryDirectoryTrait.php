<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests;

use PHPUnit\Framework\Attributes\After;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;

trait TemporaryDirectoryTrait
{
    private array $temporaryDirectories = [];

    private function createTemporaryDirectory(array $structure = []): string
    {
        $directory = Path::join(sys_get_temp_dir(), uniqid('oxid-test-', true));
        $this->temporaryDirectories[] = $directory;
        $this->createDirectoryStructure($directory, $structure);

        return $directory;
    }

    #[After]
    protected function removeTemporaryDirectories(): void
    {
        $existingDirectories = array_filter($this->temporaryDirectories, 'file_exists');
        $this->restoreWritePermissions($existingDirectories);
        (new Filesystem())->remove($existingDirectories);
        $this->temporaryDirectories = [];
    }

    private function restoreWritePermissions(array $directories): void
    {
        (new Filesystem())->chmod($directories, 0777, 0000, true);
    }

    private function createDirectoryStructure(string $directory, array $structure): void
    {
        $filesystem = new Filesystem();
        $filesystem->mkdir($directory);
        foreach ($structure as $name => $content) {
            $path = Path::join($directory, (string) $name);
            is_array($content)
                ? $this->createDirectoryStructure($path, $content)
                : $filesystem->dumpFile($path, (string) $content);
        }
    }
}
