<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Core;

use OxidEsales\Eshop\Core\Registry;
use OxidEsales\EshopCommunity\Internal\Framework\Config\Dao\ShopConfigurationSettingDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Config\DataObject\ShopConfigurationSetting;
use OxidEsales\EshopCommunity\Internal\Framework\Config\DataObject\ShopSettingType;
use OxidEsales\EshopCommunity\Tests\Integration\IntegrationTestCase;

final class ConfigMallShopUrlTest extends IntegrationTestCase
{
    public function tearDown(): void
    {
        parent::tearDown();
        Registry::getConfig()->reinitialize();
    }

    public function testReturnsMallShopUrl(): void
    {
        $this->saveSetting('sMallShopURL', 'https://subshop.example.com');

        $this->assertSame('https://subshop.example.com/', Registry::getConfig()->getMallShopUrl());
    }

    public function testIgnoresSslMallShopUrl(): void
    {
        $this->saveSetting('sMallShopURL', '');
        $this->saveSetting('sMallSSLShopURL', 'https://ssl-subshop.example.com/');

        $this->assertNull(Registry::getConfig()->getMallShopUrl());
    }

    private function saveSetting(string $name, string $value): void
    {
        $this->get(ShopConfigurationSettingDaoInterface::class)->save(
            new ShopConfigurationSetting()
                ->setShopId(1)
                ->setName($name)
                ->setType(ShopSettingType::STRING)
                ->setValue($value)
        );
        Registry::getConfig()->reinitialize();
    }
}