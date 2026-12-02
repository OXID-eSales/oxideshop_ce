<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Framework\Module\Cache;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Cache\ModuleCacheInterface;
use OxidEsales\EshopCommunity\Tests\ContainerTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemPoolInterface;

#[Group('cache')]
final class ModuleCacheTest extends TestCase
{
    use ContainerTrait;

    public function setUp(): void
    {
        parent::setUp();

        $this->get(CacheItemPoolInterface::class)->clear();
    }

    public function testGetComputesValueOnCacheMiss(): void
    {
        $value = $this->getModuleCacheService()->get('test', fn (): array => ['something']);

        $this->assertEquals(
            ['something'],
            $value
        );
    }

    public function testGetReturnsCachedValueWithoutCallingCallbackAgain(): void
    {
        $cache = $this->getModuleCacheService();
        $cache->get('test', fn (): array => ['something']);

        $this->assertSame(
            ['something'], $cache->get('test', fn (): array => ['other-thing'])
        );
    }

    public function testInvalidateTagsRemovesTaggedItems(): void
    {
        $cache = $this->getModuleCacheService();
        $cache->get('test', fn (): array => ['something'], ['tag']);

        $cache->invalidateTags(['tag']);

        $this->assertSame(
            ['second'], $cache->get('test', fn (): array => ['second'])
        );
    }

    public function testInvalidateTagsKeepsItemsWithOtherTags(): void
    {
        $cache = $this->getModuleCacheService();
        $cache->get('other', fn (): array => ['first'], ['tag']);
        $cache->get('untagged', fn (): array => ['first']);

        $cache->invalidateTags(['test_tag']);
        $this->assertSame(['first'], $cache->get('other', fn (): array => ['second']));
        $this->assertSame(['first'], $cache->get('untagged', fn (): array => ['second']));
    }

    private function getModuleCacheService(): ModuleCacheInterface
    {
        return $this->get(ModuleCacheInterface::class);
    }
}
