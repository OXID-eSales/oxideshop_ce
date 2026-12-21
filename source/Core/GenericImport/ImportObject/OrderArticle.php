<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

namespace OxidEsales\EshopCommunity\Core\GenericImport\ImportObject;

use InvalidArgumentException;

/**
 * Import object for Order Articles.
 */
class OrderArticle extends \OxidEsales\Eshop\Core\GenericImport\ImportObject\ImportObject
{
    /** @var string Database table name. */
    protected $tableName = 'oxorderarticles';

    /** @var string Shop object name. */
    protected $shopObjectName = 'oxorderarticle';

    /**
     * issued before saving an object. can modify aData for saving
     *
     * @param \OxidEsales\Eshop\Core\Model\BaseModel $shopObject        oxBase child for object
     * @param array                                  $data              Data for object
     * @param bool                                   $allowCustomShopId If true then AllowCustomShopId
     *
     * @return array
     *
     * @throws InvalidArgumentException
     */
    protected function preAssignObject($shopObject, $data, $allowCustomShopId)
    {
        $data = parent::preAssignObject($shopObject, $data, $allowCustomShopId);

        $persParamValues = @unserialize($data['OXPERSPARAM'], ['allowed_classes' => false]);
        if (is_array($persParamValues) && !$this->containsOnlyStrings($persParamValues)) {
            throw new InvalidArgumentException('ERROR: OXPERSPARAM may only contain string values!');
        }
        if (!is_array($persParamValues)) {
            $persParamValues = explode("|", $data['OXPERSPARAM']);
            $data['OXPERSPARAM'] = serialize($persParamValues);
        }
        if (array_key_exists('OXORDERSHOPID', $data)) {
            $data['OXORDERSHOPID'] = $this->getOrderShopId($data['OXORDERSHOPID']);
        }

        return $data;
    }

    /**
     * Returns formed order shop id, which should be set to data array.
     *
     * @param string $currentShopId
     *
     * @return string
     */
    protected function getOrderShopId($currentShopId)
    {
        return 1;
    }

    private function containsOnlyStrings(array $values): bool
    {
        foreach ($values as $value) {
            if (!is_string($value)) {
                return false;
            }
        }

        return true;
    }
}
