<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Application\Controller\Admin;

use OxidEsales\Eshop\Application\Controller\Admin\OrderArticle;
use OxidEsales\Eshop\Application\Model\Article;
use OxidEsales\Eshop\Core\Field;
use OxidEsales\Eshop\Core\Registry;
use OxidEsales\Eshop\Core\UtilsObject;
use OxidEsales\EshopCommunity\Tests\Integration\IntegrationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class OrderArticleTest extends IntegrationTestCase
{
    private string $testProductNumber = 'product123';

    public function setUp(): void
    {
        parent::setUp();

        Registry::getConfig()->setAdminMode(true);
    }

    public function tearDown(): void
    {
        Registry::getConfig()->setAdminMode(false);
        UtilsObject::getInstance()->resetInstanceCache(Article::class);
        unset($_POST['sSearchArtNum']);

        parent::tearDown();
    }

    public function testGetMainProductReturnsParentForVariant(): void
    {
        $parentId = $this->createTestArticle('parentProduct');
        $this->createTestArticle($this->testProductNumber, $parentId);

        $this->setRequestParameter('sSearchArtNum', $this->testProductNumber);

        $orderArticle = new OrderArticle();
        $result = $orderArticle->getMainProduct();

        $this->assertSame($parentId, $result->getId());
    }

    public function testGetMainProductFindsStandaloneArticle(): void
    {
        $articleId = $this->createTestArticle($this->testProductNumber);

        $this->setRequestParameter('sSearchArtNum', $this->testProductNumber);

        $orderArticle = new OrderArticle();
        $result = $orderArticle->getMainProduct();

        $this->assertSame($articleId, $result->getId());
    }

    public function testGetMainProductReturnsFalseForUnknownArticle(): void
    {
        $this->setRequestParameter('sSearchArtNum', 'nonExistentProductNumber');

        $orderArticle = new OrderArticle();
        $result = $orderArticle->getMainProduct();

        $this->assertFalse($result);
    }

    #[DataProvider('matchingSearchTermDataProvider')]
    public function testGetSearchProductReturnsVariantForMatchingSearchTerm(string $searchTerm): void
    {
        $parentId = $this->createTestArticle('parentProduct');
        $variantId = $this->createTestArticle($this->testProductNumber, $parentId);

        $this->setRequestParameter('sSearchArtNum', $searchTerm);

        $orderArticle = new OrderArticle();
        $result = $orderArticle->getSearchProduct();

        $this->assertNotFalse($result);
        $this->assertSame($variantId, $result->getId());
    }

    public static function matchingSearchTermDataProvider(): array
    {
        return [
            'mixed case search term' => ['PrOdUcT123'],
            'trailing space search term' => ['product123 '],
            'leading space search term' => [' product123'],
            'surrounding spaces search term' => [' product123 '],
        ];
    }

    #[DataProvider('invalidSearchTermDataProvider')]
    public function testGetSearchProductReturnsFalseForInvalidSearchTerm(mixed $searchTerm): void
    {
        if ($searchTerm !== null) {
            $this->setRequestParameter('sSearchArtNum', $searchTerm);
        }

        $orderArticle = new OrderArticle();
        $result = $orderArticle->getSearchProduct();

        $this->assertFalse($result);
    }

    public static function invalidSearchTermDataProvider(): array
    {
        return [
            'missing search term' => [null],
            'empty search term' => [''],
            'array search term' => [['product123']],
        ];
    }

    #[DataProvider('storedProductNumberWithSpacesDataProvider')]
    public function testGetSearchProductFindsProductWithSpacesInStoredProductNumber(
        string $storedProductNumber,
        string $searchTerm
    ): void {
        $productId = $this->createTestArticle($storedProductNumber);

        $this->setRequestParameter('sSearchArtNum', $searchTerm);

        $orderArticle = new OrderArticle();
        $result = $orderArticle->getSearchProduct();

        $this->assertNotFalse($result);
        $this->assertSame($productId, $result->getId());
    }

    public static function storedProductNumberWithSpacesDataProvider(): array
    {
        return [
            'trailing space stored, exact search term' => ['ABC ', 'ABC '],
            'trailing space stored, trimmed search term' => ['ABC ', 'ABC'],
            'trailing space stored, lower case search term' => ['ABC ', 'abc '],
            'leading space stored, exact search term' => [' ABC', ' ABC'],
            'leading space stored, trimmed search term' => [' ABC', 'ABC'],
            'surrounding spaces stored, exact search term' => [' ABC ', ' ABC '],
            'surrounding spaces stored, trimmed search term' => [' ABC ', 'ABC'],
        ];
    }

    #[DataProvider('storedProductNumberWithSpacesDataProvider')]
    public function testGetMainProductFindsProductWithSpacesInStoredProductNumber(
        string $storedProductNumber,
        string $searchTerm
    ): void {
        $productId = $this->createTestArticle($storedProductNumber);

        $this->setRequestParameter('sSearchArtNum', $searchTerm);

        $orderArticle = new OrderArticle();
        $result = $orderArticle->getMainProduct();

        $this->assertNotFalse($result);
        $this->assertSame($productId, $result->getId());
    }

    private function createTestArticle(string $artNum, string $parentId = ''): string
    {
        $article = oxNew(Article::class);
        $article->oxarticles__oxartnum = new Field($artNum, Field::T_RAW);
        $article->oxarticles__oxparentid = new Field($parentId, Field::T_RAW);
        $article->save();

        return $article->getId();
    }

    private function setRequestParameter(string $key, mixed $value): void
    {
        $_POST[$key] = $value;
    }
}
