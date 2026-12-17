<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Framework\Module\Cache;

use OxidEsales\EshopCommunity\Internal\Framework\Cache\Adapter\TagAwareAdapterFactoryInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Configuration\Event\ModuleClassExtensionChainChangedEvent;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Configuration\Event\ModuleConfigurationChangedEvent;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Setup\Event\FinalizingModuleActivationEvent;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Setup\Event\FinalizingModuleDeactivationEvent;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Setup\Event\ModuleSetupEvent;
use OxidEsales\EshopCommunity\Internal\Framework\Templating\Cache\ShopTemplateCacheServiceInterface;
use OxidEsales\EshopCommunity\Internal\Transition\Adapter\ShopAdapterInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class InvalidateModuleCacheEventSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly TagAwareAdapterFactoryInterface $tagAwareAdapterFactory,
        private readonly ShopAdapterInterface $shopAdapter,
        private readonly ShopTemplateCacheServiceInterface $templateCacheService,
    ) {
    }

    public function onModuleSetup(ModuleSetupEvent $event): void
    {
        $this->invalidateModuleTags($event->getShopId(), $event->getModuleId());
        $this->shopAdapter->invalidateModulesCache();
        $this->templateCacheService->invalidateCache($event->getShopId());
    }

    public function onModuleConfigurationChanged(ModuleConfigurationChangedEvent $event): void
    {
        $this->invalidateModuleTags($event->getShopId(), $event->getModuleId());
    }

    public static function getSubscribedEvents(): array
    {
        return [
            FinalizingModuleActivationEvent::class          => 'onModuleSetup',
            FinalizingModuleDeactivationEvent::class        => 'onModuleSetup',
            ModuleConfigurationChangedEvent::class          => 'onModuleConfigurationChanged',
            ModuleClassExtensionChainChangedEvent::class    => 'onClassExtensionChainChanged',
        ];
    }

    public function onClassExtensionChainChanged(ModuleClassExtensionChainChangedEvent $event): void
    {
        $this->tagAwareAdapterFactory->create($event->getShopId())->invalidateTags([ModuleCacheTag::ALL_MODULES]);
    }

    private function invalidateModuleTags(int $shopId, string $moduleId): void
    {
        $this->tagAwareAdapterFactory->create($shopId)->invalidateTags([
            ModuleCacheTag::forModule($moduleId),
            ModuleCacheTag::ALL_MODULES,
        ]);
    }
}
