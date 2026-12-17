<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Framework\Module\Cache;

use OxidEsales\EshopCommunity\Internal\Framework\Cache\Adapter\TagAwareAdapterFactoryInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Cache\InvalidateModuleCacheEventSubscriber;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Cache\ModuleCacheTag;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Configuration\DataObject\ModuleConfiguration;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Configuration\Event\ModuleClassExtensionChainChangedEvent;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Configuration\Event\ModuleConfigurationChangedEvent;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Setup\Event\FinalizingModuleActivationEvent;
use OxidEsales\EshopCommunity\Internal\Framework\Templating\Cache\ShopTemplateCacheServiceInterface;
use OxidEsales\EshopCommunity\Internal\Transition\Adapter\ShopAdapterInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\TagAwareAdapterInterface;

final class InvalidateModuleCacheEventSubscriberTest extends TestCase
{
    public function testModuleSetupInvalidatesModuleTagsAndShopCaches(): void
    {
        $shopAdapter = $this->createMock(ShopAdapterInterface::class);
        $shopAdapter->expects($this->once())->method('invalidateModulesCache');

        $templateCacheService = $this->createMock(ShopTemplateCacheServiceInterface::class);
        $templateCacheService->expects($this->once())->method('invalidateCache')->with(2);

        $subscriber = new InvalidateModuleCacheEventSubscriber(
            $this->getFactoryExpectingModuleTags(2, 'testModuleId'),
            $shopAdapter,
            $templateCacheService,
        );

        $subscriber->onModuleSetup(new FinalizingModuleActivationEvent(2, 'testModuleId'));
    }

    public function testModuleConfigurationChangeInvalidatesOnlyModuleTags(): void
    {
        $shopAdapter = $this->createMock(ShopAdapterInterface::class);
        $shopAdapter->expects($this->never())->method('invalidateModulesCache');

        $templateCacheService = $this->createMock(ShopTemplateCacheServiceInterface::class);
        $templateCacheService->expects($this->never())->method('invalidateCache');

        $subscriber = new InvalidateModuleCacheEventSubscriber(
            $this->getFactoryExpectingModuleTags(2, 'testModuleId'),
            $shopAdapter,
            $templateCacheService,
        );

        $moduleConfiguration = new ModuleConfiguration()->setId('testModuleId');
        $subscriber->onModuleConfigurationChanged(new ModuleConfigurationChangedEvent($moduleConfiguration, 2));
    }

    public function testClassExtensionChainChangeInvalidatesOnlyGlobalTag(): void
    {
        $shopId = 2;
        $cache = $this->createMock(TagAwareAdapterInterface::class);
        $cache->expects($this->once())->method('invalidateTags')->with([ModuleCacheTag::ALL_MODULES]);

        $factory = $this->createMock(TagAwareAdapterFactoryInterface::class);
        $factory->expects($this->once())->method('create')->with($shopId)->willReturn($cache);

        $shopAdapter = $this->createMock(ShopAdapterInterface::class);
        $shopAdapter->expects($this->never())->method('invalidateModulesCache');

        $templateCacheService = $this->createMock(ShopTemplateCacheServiceInterface::class);
        $templateCacheService->expects($this->never())->method('invalidateCache');

        $subscriber = new InvalidateModuleCacheEventSubscriber($factory, $shopAdapter, $templateCacheService);
        $subscriber->onClassExtensionChainChanged(new ModuleClassExtensionChainChangedEvent($shopId));

    }

    private function getFactoryExpectingModuleTags(int $shopId, string $moduleId): TagAwareAdapterFactoryInterface
    {
        $cache = $this->createMock(TagAwareAdapterInterface::class);
        $cache->expects($this->once())
            ->method('invalidateTags')
            ->with([ModuleCacheTag::forModule($moduleId), ModuleCacheTag::ALL_MODULES]);

        $factory = $this->createMock(TagAwareAdapterFactoryInterface::class);
        $factory->expects($this->once())->method('create')->with($shopId)->willReturn($cache);

        return $factory;
    }
}
