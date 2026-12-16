<?php

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Setup\Directory;

use OxidEsales\EshopCommunity\Internal\Setup\Directory\Exception\NoPermissionDirectoryException;
use OxidEsales\EshopCommunity\Internal\Setup\Directory\Service\DirectoryValidator;
use OxidEsales\EshopCommunity\Tests\TemporaryDirectoryTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Path;

final class DirectoryValidatorTest extends TestCase
{
    use TemporaryDirectoryTrait;

    private string $dir;

    protected function setUp(): void
    {
        $structure = [
            'test-folder' => [
                'out' => [
                    'pictures' => [
                        'promo' => [],
                        'master' => [],
                        'generated' => [],
                        'media' => []
                    ],
                    'media' => [],
                ],
                'log' => [],
                'tmp' => []
            ],
            'var' => []
        ];

        $this->dir = $this->createTemporaryDirectory($structure);

        parent::setUp();
    }

    public function testNoPermissionDirectories(): void
    {
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            $this->markTestSkipped('root can write to read-only directories');
        }
        chmod(Path::join($this->dir, 'test-folder/out/pictures/promo'), 0555);

        $directoryValidator = new DirectoryValidator();

        $this->expectException(NoPermissionDirectoryException::class);

        $directoryValidator->validateDirectory(
            Path::join($this->dir, 'test-folder'),
            Path::join($this->dir, 'test-folder/tmp')
        );
    }
}
