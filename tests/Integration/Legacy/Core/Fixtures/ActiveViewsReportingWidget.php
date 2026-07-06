<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Legacy\Core\Fixtures;

use OxidEsales\Eshop\Application\Component\Widget\WidgetController;
use OxidEsales\Eshop\Core\Registry;
use Symfony\Component\HttpFoundation\Response;

class ActiveViewsReportingWidget extends WidgetController
{
    public function render()
    {
        return new Response(implode('|', Registry::getConfig()->getActiveViewsIds()));
    }
}
