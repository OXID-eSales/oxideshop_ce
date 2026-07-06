<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Framework\Cache\Adapter;

use OxidEsales\EshopCommunity\Internal\Framework\Cache\Adapter\CachePoolGenerationService;
use OxidEsales\EshopCommunity\Internal\Framework\Cache\Adapter\CachePoolGenerationServiceInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Cache\Adapter\GenerationalTagAwareAdapter;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\BasicContextInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Finder\Finder;
use Symfony\Contracts\Cache\ItemInterface;

#[Group('cache')]
final class GenerationalTagAwareAdapterTest extends TestCase
{
    private string $directory;
    private CachePoolGenerationServiceInterface $generation;

    protected function setUp(): void
    {
        $this->directory = Path::join(sys_get_temp_dir(), uniqid('cache-pool-', true));
        $this->generation = $this->createStub(CachePoolGenerationServiceInterface::class);
        $this->generation->method('getDirectory')->willReturn($this->directory);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->directory);
    }

    public function testKeepsTagVersionsOutOfOpcache(): void
    {
        $this->storeTaggedItem('value');

        $plainTagVersionFiles = (new Finder())->files()->in(Path::join($this->directory, 'tags'))->notContains('<?php');

        $this->assertCount(1, $plainTagVersionFiles);
    }

    public function testSeesTagInvalidationOfOtherInstance(): void
    {
        $this->storeTaggedItem('old');

        (new GenerationalTagAwareAdapter($this->generation, 1))->invalidateTags(['some-tag']);

        $this->assertSame('new', $this->storeTaggedItem('new'));
    }

    public function testWritesToGenerationRenewedAfterItsCreation(): void
    {
        $generation = $this->createGeneration();
        $pool = new GenerationalTagAwareAdapter($generation, 1);
        $pool->getItem('some-key');
        $generation->renew(1);

        $pool->save($pool->getItem('some-key')->set('value'));

        $this->assertTrue(
            (new GenerationalTagAwareAdapter($this->createGeneration(), 1))->getItem('some-key')->isHit()
        );
    }

    private function createGeneration(): CachePoolGenerationService
    {
        $context = $this->createStub(BasicContextInterface::class);
        $context->method('getCacheDirectory')->willReturn($this->directory);

        return new CachePoolGenerationService($context, new Filesystem(), new NullLogger());
    }

    private function storeTaggedItem(string $value): string
    {
        $pool = new GenerationalTagAwareAdapter($this->generation, 1);

        return $pool->get('some-key', static function (ItemInterface $item) use ($value): string {
            $item->tag('some-tag');

            return $value;
        });
    }
}
