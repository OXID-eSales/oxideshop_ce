<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Framework\Theme\Install\Service;

use OxidEsales\EshopCommunity\Internal\Framework\Module\Configuration\Dao\ShopConfigurationDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Activation\Service\ThemeActivationServiceInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Configuration\Dao\ThemeConfigurationDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Configuration\DataObject\Setting;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Configuration\DataObject\ThemeConfiguration;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Configuration\Provider\ThemeConfigurationProviderInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Install\Service\ThemeConfigurationInstaller;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Install\Service\ThemeConfigurationInstallerInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\MetaData\Provider\ThemeMetaDataProviderInterface;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\BasicContextInterface;
use OxidEsales\EshopCommunity\Tests\ContainerTrait;
use OxidEsales\EshopCommunity\Tests\Integration\IntegrationTestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Filesystem\Path;

final class ThemeConfigurationInstallerTest extends IntegrationTestCase
{
    use ContainerTrait;

    private string $themePath;
    private string $themeId = 'testTheme';

    public function setUp(): void
    {
        parent::setUp();

        $this->themePath = realpath(__DIR__ . '/../Fixtures/testTheme');
    }

    public function testInstallCreatesYamlForAllShops(): void
    {
        $this->get(ThemeConfigurationInstallerInterface::class)->install($this->themePath);

        foreach ($this->get(BasicContextInterface::class)->getAllShopIds() as $shopId) {
            $this->assertTrue(
                $this->get(ThemeConfigurationDaoInterface::class)->exists($this->themeId, $shopId)
            );
        }
    }

    public function testInstallCreatesYamlForConfiguredSubshops(): void
    {
        $subshopDirectory = $this->get(BasicContextInterface::class)->getShopConfigurationDirectory(2);
        $this->get('oxid_esales.symfony.file_system')->mkdir($subshopDirectory);

        $this->get(ThemeConfigurationInstallerInterface::class)->install($this->themePath);

        $dao = $this->get(ThemeConfigurationDaoInterface::class);
        $this->assertTrue($dao->exists($this->themeId, 1));
        $this->assertTrue($dao->exists($this->themeId, 2));
    }

    public function testInstallWritesDefaultSettingValues(): void
    {
        $this->get(ThemeConfigurationInstallerInterface::class)->install($this->themePath);

        $configuration = $this->get(ThemeConfigurationDaoInterface::class)
            ->get($this->themeId, $this->get(BasicContextInterface::class)->getDefaultShopId());

        $settings = [];
        foreach ($configuration->getThemeSettings() as $setting) {
            $settings[$setting->getName()] = $setting->getValue();
        }

        $this->assertSame('defaultValue', $settings['testStringSetting']);
        $this->assertTrue($settings['testBoolSetting']);
        $this->assertSame('option1', $settings['testSelectSetting']);
    }

    public function testReinstallPreservesCustomisedSettingValues(): void
    {
        $installer = $this->get(ThemeConfigurationInstallerInterface::class);
        $dao = $this->get(ThemeConfigurationDaoInterface::class);
        $shopId = $this->get(BasicContextInterface::class)->getDefaultShopId();

        $installer->install($this->themePath);

        $configuration = $dao->get($this->themeId, $shopId);
        foreach ($configuration->getThemeSettings() as $setting) {
            if ($setting->getName() === 'testStringSetting') {
                $setting->setValue('customValue');
            }
        }
        $dao->save($configuration, $shopId);

        $installer->install($this->themePath);

        $reinstalled = $dao->get($this->themeId, $shopId);
        foreach ($reinstalled->getThemeSettings() as $setting) {
            if ($setting->getName() === 'testStringSetting') {
                $this->assertSame('customValue', $setting->getValue());
                return;
            }
        }

        $this->fail('Setting testStringSetting not found after reinstall');
    }

    public function testReinstallAddsSettingsNewInTheme(): void
    {
        $dao = $this->get(ThemeConfigurationDaoInterface::class);
        $shopId = $this->get(BasicContextInterface::class)->getDefaultShopId();
        $installedConfiguration = (new ThemeConfiguration())
            ->setId($this->themeId)
            ->setTitle('Test Theme')
            ->setSource('old/source/path')
            ->addThemeSetting(
                (new Setting())
                    ->setName('testStringSetting')
                    ->setType('str')
                    ->setValue('customValue')
            );
        $dao->save($installedConfiguration, $shopId);

        $this->get(ThemeConfigurationInstallerInterface::class)->install($this->themePath);

        $configuration = $dao->get($this->themeId, $shopId);
        $this->assertSame('customValue', $configuration->getSettingByName('testStringSetting')->getValue());
        $this->assertTrue($configuration->getSettingByName('testBoolSetting')->getValue());
        $this->assertSame('option1', $configuration->getSettingByName('testSelectSetting')->getValue());
    }

    public function testReinstallRemovesSettingsNoLongerInTheme(): void
    {
        $installer = $this->get(ThemeConfigurationInstallerInterface::class);
        $dao = $this->get(ThemeConfigurationDaoInterface::class);
        $shopId = $this->get(BasicContextInterface::class)->getDefaultShopId();
        $installer->install($this->themePath);
        $configuration = $dao->get($this->themeId, $shopId);
        $configuration->addThemeSetting(
            (new Setting())
                ->setName('removedSetting')
                ->setType('str')
                ->setValue('someValue')
        );
        $dao->save($configuration, $shopId);

        $installer->install($this->themePath);

        $this->assertNull($dao->get($this->themeId, $shopId)->getSettingByName('removedSetting'));
    }

    public function testReinstallUpdatesTitleAndSource(): void
    {
        $installer = $this->get(ThemeConfigurationInstallerInterface::class);
        $dao = $this->get(ThemeConfigurationDaoInterface::class);
        $context = $this->get(BasicContextInterface::class);
        $shopId = $context->getDefaultShopId();
        $installer->install($this->themePath);
        $configuration = $dao->get($this->themeId, $shopId);
        $configuration->setTitle('Old Title');
        $configuration->setSource('old/source/path');
        $dao->save($configuration, $shopId);

        $installer->install($this->themePath);

        $configuration = $dao->get($this->themeId, $shopId);
        $this->assertSame('Test Theme', $configuration->getTitle());
        $this->assertSame(
            Path::makeRelative($this->themePath, $context->getShopRootPath()),
            $configuration->getSource()
        );
    }

    public function testInstallSavesThemeTitle(): void
    {
        $this->get(ThemeConfigurationInstallerInterface::class)->install($this->themePath);

        $configuration = $this->get(ThemeConfigurationDaoInterface::class)
            ->get($this->themeId, $this->get(BasicContextInterface::class)->getDefaultShopId());

        $this->assertSame('Test Theme', $configuration->getTitle());
    }

    public function testInstallSavesSourcePath(): void
    {
        $context = $this->get(BasicContextInterface::class);
        $this->get(ThemeConfigurationInstallerInterface::class)->install($this->themePath);

        $configuration = $this->get(ThemeConfigurationDaoInterface::class)
            ->get($this->themeId, $context->getDefaultShopId());

        $expectedSource = Path::makeRelative($this->themePath, $context->getShopRootPath());
        $this->assertSame($expectedSource, $configuration->getSource());
    }

    public function testIsInstalledReturnsFalseBeforeInstall(): void
    {
        $this->assertFalse(
            $this->get(ThemeConfigurationInstallerInterface::class)->isInstalled($this->themePath)
        );
    }

    public function testIsInstalledReturnsTrueAfterInstall(): void
    {
        $this->get(ThemeConfigurationInstallerInterface::class)->install($this->themePath);

        $this->assertTrue(
            $this->get(ThemeConfigurationInstallerInterface::class)->isInstalled($this->themePath)
        );
    }

    public function testIsInstalledReturnsFalseWhenInstalledFromAnotherPath(): void
    {
        $this->get(ThemeConfigurationInstallerInterface::class)->install($this->themePath);

        $dao = $this->get(ThemeConfigurationDaoInterface::class);
        $shopId = $this->get(BasicContextInterface::class)->getDefaultShopId();
        $configuration = $dao->get($this->themeId, $shopId);
        $configuration->setSource('source/Application/views/' . $this->themeId);
        $dao->save($configuration, $shopId);

        $this->assertFalse(
            $this->get(ThemeConfigurationInstallerInterface::class)->isInstalled($this->themePath)
        );
    }

    public function testIsInstalledReturnsFalseWhenSettingIsNewInTheme(): void
    {
        $installer = $this->get(ThemeConfigurationInstallerInterface::class);
        $dao = $this->get(ThemeConfigurationDaoInterface::class);
        $shopId = $this->get(BasicContextInterface::class)->getDefaultShopId();
        $installer->install($this->themePath);
        $configuration = $dao->get($this->themeId, $shopId);
        $installedConfiguration = (new ThemeConfiguration())
            ->setId($this->themeId)
            ->setTitle($configuration->getTitle())
            ->setSource($configuration->getSource())
            ->addThemeSetting($configuration->getSettingByName('testStringSetting'));
        $dao->save($installedConfiguration, $shopId);

        $this->assertFalse($installer->isInstalled($this->themePath));
    }

    public function testIsInstalledReturnsFalseWhenSettingIsNoLongerInTheme(): void
    {
        $installer = $this->get(ThemeConfigurationInstallerInterface::class);
        $dao = $this->get(ThemeConfigurationDaoInterface::class);
        $shopId = $this->get(BasicContextInterface::class)->getDefaultShopId();
        $installer->install($this->themePath);
        $configuration = $dao->get($this->themeId, $shopId);
        $configuration->addThemeSetting(
            (new Setting())
                ->setName('removedSetting')
                ->setType('str')
                ->setValue('someValue')
        );
        $dao->save($configuration, $shopId);

        $this->assertFalse($installer->isInstalled($this->themePath));
    }

    public function testReinstallDoesNotLeakStateAcrossShops(): void
    {
        $dao = $this->get(ThemeConfigurationDaoInterface::class);

        $shopConfigurationDao = $this->createStub(ShopConfigurationDaoInterface::class);
        $shopConfigurationDao->method('getShopIds')->willReturn([1, 2]);

        $context = $this->createStub(BasicContextInterface::class);
        $context->method('getDefaultShopId')->willReturn(1);
        $context->method('getShopRootPath')->willReturn(
            $this->get(BasicContextInterface::class)->getShopRootPath()
        );

        $installer = new ThemeConfigurationInstaller(
            $this->get(ThemeMetaDataProviderInterface::class),
            $this->get(ThemeConfigurationProviderInterface::class),
            $dao,
            $shopConfigurationDao,
            $context,
            $this->get(ThemeActivationServiceInterface::class),
            $this->get(LoggerInterface::class),
        );

        $installer->install($this->themePath);

        $shop1Config = $dao->get($this->themeId, 1);
        foreach ($shop1Config->getThemeSettings() as $setting) {
            if ($setting->getName() === 'testStringSetting') {
                $setting->setValue('shop1custom');
            }
        }
        $dao->save($shop1Config, 1);

        $installer->install($this->themePath);

        $reinstalledShop2 = $dao->get($this->themeId, 2);

        $settings = [];
        foreach ($reinstalledShop2->getThemeSettings() as $setting) {
            $settings[$setting->getName()] = $setting->getValue();
        }
        $this->assertSame('defaultValue', $settings['testStringSetting'], 'Shop 2 must not inherit shop 1 custom value');
    }
}
