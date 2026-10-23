<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Framework\Theme\Install\Service;

use OxidEsales\EshopCommunity\Internal\Framework\Module\Configuration\Dao\ShopConfigurationDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Activation\Service\ThemeActivationServiceInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Configuration\Dao\ThemeConfigurationDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Configuration\DataObject\Setting;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Configuration\DataObject\ThemeConfiguration;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Configuration\Provider\ThemeConfigurationProviderInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Install\Exception\ThemeConfigurationInstallException;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Install\Service\ThemeConfigurationInstaller;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\MetaData\DataObject\ThemeMetaData;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\MetaData\Provider\ThemeMetaDataProviderInterface;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\BasicContextInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class ThemeConfigurationInstallerTest extends TestCase
{
    private string $themePath = '/some/theme/path';

    public function testInstallSavesConfigurationForEachShop(): void
    {
        $savedShopIds = [];
        $dao = $this->createStub(ThemeConfigurationDaoInterface::class);
        $dao->method('exists')->willReturn(false);
        $dao->method('save')->willReturnCallback(function (ThemeConfiguration $config, int $shopId) use (&$savedShopIds) {
            $savedShopIds[] = $shopId;
        });

        $this->createInstaller($dao, shopIds: [1, 2, 3])->install($this->themePath);

        $this->assertSame([1, 2, 3], $savedShopIds);
    }

    public function testInstallDoesNotLeakConfigurationBetweenShops(): void
    {
        $shop1Existing = $this->buildConfiguration(settingValues: ['testSetting' => 'shop1CustomValue']);
        $shop2Existing = $this->buildConfiguration(settingValues: []);

        $savedConfigs = [];
        $dao = $this->createStub(ThemeConfigurationDaoInterface::class);
        $dao->method('exists')->willReturn(true);
        $dao->method('get')->willReturnOnConsecutiveCalls($shop1Existing, $shop2Existing);
        $dao->method('save')->willReturnCallback(function (ThemeConfiguration $config, int $shopId) use (&$savedConfigs) {
            $savedConfigs[$shopId] = $config;
        });

        $this->createInstaller($dao, shopIds: [1, 2])->install($this->themePath);

        $this->assertSettingValue('shop1CustomValue', 'testSetting', $savedConfigs[1]);
        $this->assertSettingValue('defaultValue', 'testSetting', $savedConfigs[2]);
    }

    public function testReinstallReplacesStoredValueWhenSettingTypeChanged(): void
    {
        $storedBoolSetting = (new Setting())->setName('testSetting')->setType('bool')->setValue(true);
        $installed = (new ThemeConfiguration())->setId('testTheme')->addThemeSetting($storedBoolSetting);

        $savedConfigs = [];
        $dao = $this->createStub(ThemeConfigurationDaoInterface::class);
        $dao->method('exists')->willReturn(true);
        $dao->method('get')->willReturn($installed);
        $dao->method('save')->willReturnCallback(function (ThemeConfiguration $config, int $shopId) use (&$savedConfigs) {
            $savedConfigs[$shopId] = $config;
        });

        $this->createInstaller($dao, shopIds: [1])->install($this->themePath);

        $this->assertSettingValue('defaultValue', 'testSetting', $savedConfigs[1]);
        $this->assertSame('str', $savedConfigs[1]->getSettingByName('testSetting')->getType());
    }

    public function testReinstallLogsWarningWhenSettingTypeChanged(): void
    {
        $storedBoolSetting = (new Setting())->setName('testSetting')->setType('bool')->setValue(true);
        $installed = (new ThemeConfiguration())->setId('testTheme')->addThemeSetting($storedBoolSetting);

        $dao = $this->createStub(ThemeConfigurationDaoInterface::class);
        $dao->method('exists')->willReturn(true);
        $dao->method('get')->willReturn($installed);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with(
                $this->anything(),
                [
                    'shopId' => 1,
                    'themeId' => 'testTheme',
                    'settingName' => 'testSetting',
                    'previousType' => 'bool',
                    'previousValue' => true,
                    'type' => 'str',
                    'value' => 'defaultValue',
                ]
            );

        $this->createInstaller($dao, shopIds: [1], logger: $logger)->install($this->themePath);
    }

    public function testReinstallLogsNothingWhenSettingTypeIsUnchanged(): void
    {
        $dao = $this->createStub(ThemeConfigurationDaoInterface::class);
        $dao->method('exists')->willReturn(true);
        $dao->method('get')->willReturn($this->buildConfiguration(settingValues: ['testSetting' => 'customValue']));

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('warning');

        $this->createInstaller($dao, shopIds: [1], logger: $logger)->install($this->themePath);
    }

    public function testInstallThrowsWhenShopFails(): void
    {
        $this->expectException(ThemeConfigurationInstallException::class);

        $dao = $this->createStub(ThemeConfigurationDaoInterface::class);
        $dao->method('exists')->willReturn(false);
        $dao->method('save')->willThrowException(new \RuntimeException('permission denied'));

        $this->createInstaller($dao, shopIds: [1])->install($this->themePath);
    }

    public function testUninstallThrowsWhenShopFails(): void
    {
        $this->expectException(ThemeConfigurationInstallException::class);

        $dao = $this->createStub(ThemeConfigurationDaoInterface::class);
        $dao->method('delete')->willThrowException(new \RuntimeException('permission denied'));

        $this->createInstaller($dao, shopIds: [1])->uninstall($this->themePath);
    }

    public function testUninstallDeactivatesThemeBeforeDeletingConfigurationOfEachShop(): void
    {
        $calls = [];
        $activationService = $this->createStub(ThemeActivationServiceInterface::class);
        $activationService->method('deactivate')->willReturnCallback(
            function (string $themeId, int $shopId) use (&$calls): void {
                $calls[] = "deactivate $themeId $shopId";
            }
        );
        $dao = $this->createStub(ThemeConfigurationDaoInterface::class);
        $dao->method('delete')->willReturnCallback(
            function (string $themeId, int $shopId) use (&$calls): void {
                $calls[] = "delete $themeId $shopId";
            }
        );

        $this->createInstaller($dao, shopIds: [1, 2], activationService: $activationService)
            ->uninstall($this->themePath);

        $this->assertSame(
            ['deactivate testTheme 1', 'delete testTheme 1', 'deactivate testTheme 2', 'delete testTheme 2'],
            $calls
        );
    }

    public function testIsInstalledReturnsFalseWhenMissingForAnyShop(): void
    {
        $dao = $this->createStub(ThemeConfigurationDaoInterface::class);
        $dao->method('exists')->willReturnOnConsecutiveCalls(true, false);
        $dao->method('get')->willReturn(
            $this->buildInstalledConfiguration()
        );

        $this->assertFalse(
            $this->createInstaller($dao, shopIds: [1, 2])->isInstalled($this->themePath)
        );
    }

    public function testIsInstalledReturnsTrueWhenInstalledFromThemePathForAllShops(): void
    {
        $dao = $this->createStub(ThemeConfigurationDaoInterface::class);
        $dao->method('exists')->willReturn(true);
        $dao->method('get')->willReturn(
            $this->buildInstalledConfiguration()
        );

        $this->assertTrue(
            $this->createInstaller($dao, shopIds: [1, 2])->isInstalled($this->themePath)
        );
    }

    public function testIsInstalledReturnsFalseWhenInstalledFromAnotherPathForAnyShop(): void
    {
        $dao = $this->createStub(ThemeConfigurationDaoInterface::class);
        $dao->method('exists')->willReturn(true);
        $dao->method('get')->willReturnOnConsecutiveCalls(
            $this->buildInstalledConfiguration(),
            $this->buildInstalledConfiguration()->setSource('source/Application/views/testTheme'),
        );

        $this->assertFalse(
            $this->createInstaller($dao, shopIds: [1, 2])->isInstalled($this->themePath)
        );
    }

    public function testIsInstalledReturnsFalseWhenSettingIsMissingForAnyShop(): void
    {
        $dao = $this->createStub(ThemeConfigurationDaoInterface::class);
        $dao->method('exists')->willReturn(true);
        $dao->method('get')->willReturnOnConsecutiveCalls(
            $this->buildInstalledConfiguration(),
            (new ThemeConfiguration())->setSource('../../some/theme/path'),
        );

        $this->assertFalse(
            $this->createInstaller($dao, shopIds: [1, 2])->isInstalled($this->themePath)
        );
    }

    public function testIsInstalledReturnsFalseWhenSettingIsNoLongerInThemeForAnyShop(): void
    {
        $dao = $this->createStub(ThemeConfigurationDaoInterface::class);
        $dao->method('exists')->willReturn(true);
        $dao->method('get')->willReturnOnConsecutiveCalls(
            $this->buildInstalledConfiguration(),
            $this->buildInstalledConfiguration()->addThemeSetting(
                (new Setting())->setName('removedSetting')->setType('str')->setValue('someValue')
            ),
        );

        $this->assertFalse(
            $this->createInstaller($dao, shopIds: [1, 2])->isInstalled($this->themePath)
        );
    }

    public function testInstallSavesConfigurationForDefaultShopWhenNoShopIsConfigured(): void
    {
        $savedShopIds = [];
        $dao = $this->createStub(ThemeConfigurationDaoInterface::class);
        $dao->method('exists')->willReturn(false);
        $dao->method('save')->willReturnCallback(function (ThemeConfiguration $config, int $shopId) use (&$savedShopIds) {
            $savedShopIds[] = $shopId;
        });

        $this->createInstaller($dao, shopIds: [])->install($this->themePath);

        $this->assertSame([1], $savedShopIds);
    }

    public function testInstallDeduplicatesAndSortsShopIds(): void
    {
        $savedShopIds = [];
        $dao = $this->createStub(ThemeConfigurationDaoInterface::class);
        $dao->method('exists')->willReturn(false);
        $dao->method('save')->willReturnCallback(function (ThemeConfiguration $config, int $shopId) use (&$savedShopIds) {
            $savedShopIds[] = $shopId;
        });

        $this->createInstaller($dao, shopIds: [3, 1, 2, 1])->install($this->themePath);

        $this->assertSame([1, 2, 3], $savedShopIds);
    }

    private function createInstaller(
        ThemeConfigurationDaoInterface $dao,
        array $shopIds = [1],
        ?ThemeActivationServiceInterface $activationService = null,
        ?LoggerInterface $logger = null,
    ): ThemeConfigurationInstaller {
        $metaData = (new ThemeMetaData())->setId('testTheme');

        $metaDataProvider = $this->createStub(ThemeMetaDataProviderInterface::class);
        $metaDataProvider->method('get')->willReturn($metaData);

        $defaultSetting = (new Setting())->setName('testSetting')->setType('str')->setValue('defaultValue');
        $defaultConfiguration = (new ThemeConfiguration())->addThemeSetting($defaultSetting);

        $configurationProvider = $this->createStub(ThemeConfigurationProviderInterface::class);
        $configurationProvider->method('get')->willReturn($defaultConfiguration);

        $shopConfigurationDao = $this->createStub(ShopConfigurationDaoInterface::class);
        $shopConfigurationDao->method('getShopIds')->willReturn($shopIds);

        $context = $this->createStub(BasicContextInterface::class);
        $context->method('getDefaultShopId')->willReturn(1);
        $context->method('getShopRootPath')->willReturn('/shop/root');

        return new ThemeConfigurationInstaller(
            $metaDataProvider,
            $configurationProvider,
            $dao,
            $shopConfigurationDao,
            $context,
            $activationService ?? $this->createStub(ThemeActivationServiceInterface::class),
            $logger ?? $this->createStub(LoggerInterface::class),
        );
    }

    private function buildInstalledConfiguration(): ThemeConfiguration
    {
        return (new ThemeConfiguration())
            ->setSource('../../some/theme/path')
            ->addThemeSetting((new Setting())->setName('testSetting')->setType('str')->setValue('customValue'));
    }

    private function buildConfiguration(array $settingValues): ThemeConfiguration
    {
        $config = (new ThemeConfiguration())->setId('testTheme');

        foreach ($settingValues as $name => $value) {
            $config->addThemeSetting((new Setting())->setName($name)->setType('str')->setValue($value));
        }

        return $config;
    }

    private function assertSettingValue(mixed $expected, string $name, ThemeConfiguration $config): void
    {
        foreach ($config->getThemeSettings() as $setting) {
            if ($setting->getName() === $name) {
                $this->assertSame($expected, $setting->getValue());
                return;
            }
        }

        $this->fail("Setting '$name' not found in configuration");
    }
}
