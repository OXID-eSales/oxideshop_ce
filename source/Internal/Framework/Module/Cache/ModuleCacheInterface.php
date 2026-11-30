<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

namespace OxidEsales\EshopCommunity\Internal\Framework\Module\Cache;

interface ModuleCacheInterface
{
    public function deleteItem(string $key): void;

    /**
     * @param string[] $tags
     */
    public function put(string $key, array $data, array $tags = []): void;

    public function get(string $key): array;

    public function exists(string $key): bool;

    /**
     * @param string[] $tags
     */
    public function invalidateTags(array $tags): void;
}
