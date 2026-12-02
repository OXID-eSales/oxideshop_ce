<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

namespace OxidEsales\EshopCommunity\Internal\Framework\Module\Cache;

interface ModuleCacheInterface
{
    /**
     * Returns the cached data for the key. On a cache miss, the callback computes the data,
     * which is then stored with the given tags.
     *
     * @param callable(): array $callback
     * @param string[] $tags
     */
    public function get(string $key, callable $callback, array $tags = []): array;

    /**
     * @param string[] $tags
     */
    public function invalidateTags(array $tags): void;
}
