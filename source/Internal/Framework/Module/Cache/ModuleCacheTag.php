<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Framework\Module\Cache;

final class ModuleCacheTag
{
    private const string PREFIX = 'oxid_esales.cache.';

    /**
     * Tag for entries built from all active modules (module ids, paths, controllers, class extension chain).
     */
    public const string ALL_MODULES = self::PREFIX . 'modules';

    public static function forModule(string $moduleId): string
    {
        return self::PREFIX . 'module.' . $moduleId;
    }
}