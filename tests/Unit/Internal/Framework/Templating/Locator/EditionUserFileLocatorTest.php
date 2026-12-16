<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Framework\Templating\Locator;

use OxidEsales\EshopCommunity\Internal\Framework\Templating\Locator\EditionUserFileLocator;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Bridge\AdminThemeBridgeInterface;
use OxidEsales\EshopCommunity\Tests\TemporaryDirectoryTrait;
use OxidEsales\EshopCommunity\Tests\Unit\Internal\BasicContextStub;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class EditionUserFileLocatorTest extends TestCase
{
    use TemporaryDirectoryTrait;

    private string $rootDirectory;

    #[DataProvider('dataProviderTestLocate')]
    public function testLocate($edition)
    {
        $this->createModuleStructure($edition);
        $locator = new EditionUserFileLocator(
            $this->getAdminThemeStub(),
            $this->getContext($edition),
            new Filesystem()
        );

        $expectedPath = $this->rootDirectory .
            '/testSourcePath' .
            $edition .
            '/Application/views/admin/user.xml';
        $this->assertSame([$expectedPath], $locator->locate());
    }

    public static function dataProviderTestLocate(): array
    {
        return [
            ['CE'],
            ['PE'],
            ['EE'],
        ];
    }

    private function getAdminThemeStub(): AdminThemeBridgeInterface
    {
        $adminTheme = $this->createStub(AdminThemeBridgeInterface::class);
        $adminTheme->method('getActiveTheme')->willReturn('admin');

        return $adminTheme;
    }

    private function getContext(string $edition): BasicContextStub
    {
        $context = new BasicContextStub();
        $context->setEdition($edition);
        $context->setCommunityEditionSourcePath($this->rootDirectory . '/testSourcePathCE');
        $context->setProfessionalEditionRootPath($this->rootDirectory . '/testSourcePathPE');
        $context->setEnterpriseEditionRootPath($this->rootDirectory . '/testSourcePathEE');

        return $context;
    }

    private function createModuleStructure($edition)
    {
        $shopPath = 'testSourcePath' . $edition;
        $structure = [
            $shopPath => [
                'Application' => [
                    'views' => [
                        'admin' => [
                            'user.xml' => '*this is menu xml for test*'
                        ]
                    ]
                ]
            ]
        ];

        $this->rootDirectory = $this->createTemporaryDirectory($structure);
    }
}
