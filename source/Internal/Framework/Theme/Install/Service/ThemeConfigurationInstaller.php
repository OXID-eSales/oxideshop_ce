<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Framework\Theme\Install\Service;

use OxidEsales\EshopCommunity\Internal\Framework\Module\Configuration\Dao\ShopConfigurationDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Activation\Service\ThemeActivationServiceInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Configuration\Dao\ThemeConfigurationDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Configuration\DataObject\Setting;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Configuration\DataObject\ThemeConfiguration;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Configuration\Provider\ThemeConfigurationProviderInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Install\Exception\ThemeConfigurationInstallException;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\MetaData\Provider\ThemeMetaDataProviderInterface;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\BasicContextInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Filesystem\Path;
use Throwable;

readonly class ThemeConfigurationInstaller implements ThemeConfigurationInstallerInterface
{
    public function __construct(
        private ThemeMetaDataProviderInterface $metaDataProvider,
        private ThemeConfigurationProviderInterface $configurationProvider,
        private ThemeConfigurationDaoInterface $themeConfigurationDao,
        private ShopConfigurationDaoInterface $shopConfigurationDao,
        private BasicContextInterface $context,
        private ThemeActivationServiceInterface $themeActivationService,
        private LoggerInterface $logger,
    ) {
    }

    public function install(string $themePath): void
    {
        $metadata = $this->metaDataProvider->get($themePath);
        $defaultConfiguration = $this->configurationProvider->get($themePath);
        $defaultConfiguration->setId($metadata->getId());
        $defaultConfiguration->setTitle($metadata->getTitle());
        $defaultConfiguration->setSource($this->getSource($themePath));

        foreach ($this->getShopIds() as $shopId) {
            try {
                $configuration = clone $defaultConfiguration;

                if ($this->themeConfigurationDao->exists($configuration->getId(), $shopId)) {
                    $this->keepCustomisedValues(
                        $configuration,
                        $this->themeConfigurationDao->get($configuration->getId(), $shopId),
                        $shopId
                    );
                }

                $this->themeConfigurationDao->save($configuration, $shopId);
            } catch (Throwable $e) {
                throw new ThemeConfigurationInstallException(
                    sprintf('Failed to install theme configuration for shop %d: %s', $shopId, $e->getMessage()),
                    previous: $e
                );
            }
        }
    }

    public function uninstall(string $themePath): void
    {
        $themeId = $this->metaDataProvider->get($themePath)->getId();

        foreach ($this->getShopIds() as $shopId) {
            try {
                $this->themeActivationService->deactivate($themeId, $shopId);
                $this->themeConfigurationDao->delete($themeId, $shopId);
            } catch (Throwable $e) {
                throw new ThemeConfigurationInstallException(
                    sprintf('Failed to uninstall theme configuration for shop %d: %s', $shopId, $e->getMessage()),
                    previous: $e
                );
            }
        }
    }

    public function isInstalled(string $themePath): bool
    {
        $themeId = $this->metaDataProvider->get($themePath)->getId();
        $source = $this->getSource($themePath);
        $settingNames = $this->getSettingNames($this->configurationProvider->get($themePath));

        foreach ($this->getShopIds() as $shopId) {
            if (!$this->themeConfigurationDao->exists($themeId, $shopId)) {
                return false;
            }

            $configuration = $this->themeConfigurationDao->get($themeId, $shopId);
            if (
                $configuration->getSource() !== $source
                || $this->getSettingNames($configuration) !== $settingNames
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return string[]
     */
    private function getSettingNames(ThemeConfiguration $configuration): array
    {
        $settingNames = array_map(
            fn (Setting $setting): string => $setting->getName(),
            $configuration->getThemeSettings()
        );

        sort($settingNames);

        return $settingNames;
    }

    private function getSource(string $themePath): string
    {
        return Path::makeRelative($themePath, $this->context->getShopRootPath());
    }

    private function keepCustomisedValues(
        ThemeConfiguration $configuration,
        ThemeConfiguration $installed,
        int $shopId
    ): void {
        foreach ($configuration->getThemeSettings() as $setting) {
            $installedSetting = $installed->getSettingByName($setting->getName());
            if ($installedSetting === null) {
                continue;
            }

            if ($installedSetting->getType() === $setting->getType()) {
                $setting->setValue($installedSetting->getValue());
            } else {
                $this->logTypeChange($shopId, $configuration->getId(), $installedSetting, $setting);
            }
        }
    }

    private function logTypeChange(int $shopId, string $themeId, Setting $installedSetting, Setting $setting): void
    {
        $this->logger->warning(
            'Type of theme setting changed. Its value was replaced with the value from config.yaml',
            [
                'shopId' => $shopId,
                'themeId' => $themeId,
                'settingName' => $setting->getName(),
                'previousType' => $installedSetting->getType(),
                'previousValue' => $installedSetting->getValue(),
                'type' => $setting->getType(),
                'value' => $setting->getValue(),
            ]
        );
    }

    /**
     * @return int[]
     */
    private function getShopIds(): array
    {
        $shopIds = array_unique(
            array_merge([$this->context->getDefaultShopId()], $this->shopConfigurationDao->getShopIds())
        );

        sort($shopIds);

        return $shopIds;
    }
}
