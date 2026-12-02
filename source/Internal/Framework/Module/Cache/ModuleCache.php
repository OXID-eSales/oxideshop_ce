<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Framework\Module\Cache;

use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

class ModuleCache implements ModuleCacheInterface
{
    public function __construct(private readonly TagAwareCacheInterface $cache)
    {
    }

    public function get(string $key, callable $callback, array $tags = []): array
    {
        return $this->cache->get(
            $key,
            static function (ItemInterface $item) use ($callback, $tags): array {
                if ($tags !== []) {
                    $item->tag($tags);
                }

                return $callback();
            }
        );
    }

    public function invalidateTags(array $tags): void
    {
        $this->cache->invalidateTags($tags);
    }
}
