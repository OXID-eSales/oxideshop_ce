<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Framework\Cache;

use OxidEsales\EshopCommunity\Internal\Framework\Cache\ShopCacheCleanerInterface;
use OxidEsales\EshopCommunity\Tests\ContainerTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemPoolInterface;

#[Group('cache')]
final class ShopCacheFacadeTest extends TestCase
{
    use ContainerTrait;

    public function testDeleteShopRelatedCache(): void
    {
        $cachePool = $this->get(CacheItemPoolInterface::class);
        $cachePool->save($cachePool->getItem('test')->set(['something']));

        $this->get(ShopCacheCleanerInterface::class)->clear(1);

        $this->assertFalse($cachePool->hasItem('test'));
    }
}
