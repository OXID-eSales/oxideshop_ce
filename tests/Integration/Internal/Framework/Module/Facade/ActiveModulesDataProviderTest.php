<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Framework\Module\Facade;

use OxidEsales\EshopCommunity\Internal\Framework\Module\Cache\ModuleCacheInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Cache\ModuleCacheTag;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Configuration\Dao\Chain\ClassExtensionsChainDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Configuration\Dao\ModuleConfigurationDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Configuration\Dao\ShopConfigurationDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Configuration\DataObject\ClassExtensionsChain;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Configuration\DataObject\ModuleConfiguration;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Configuration\DataObject\ModuleConfiguration\ClassExtension;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Configuration\DataObject\ModuleConfiguration\Controller;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Facade\ActiveModulesDataProvider;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Facade\ActiveModulesDataProviderInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Path\ModulePathResolverInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Setup\Service\ActiveClassExtensionChainResolverInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Setup\Service\ModuleActivationServiceInterface;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\BasicContext;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;
use OxidEsales\EshopCommunity\Tests\ContainerTrait;
use OxidEsales\EshopCommunity\Tests\Integration\IntegrationTestCase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Filesystem\Path;

final class ActiveModulesDataProviderTest extends IntegrationTestCase
{
    use ContainerTrait;

    private string $activeModuleId = 'activeModuleId';
    private string $activeModulePath = 'some-path-active';
    private string $activeModuleSource = 'some-source-active';
    private string $inactiveModuleId = 'inActiveModuleId';
    private string $inactiveModulePath = 'some-path-inactive';
    private string $inactiveModuleSource = 'some-source-inactive';

    private BasicContext $context;

    public function setUp(): void
    {
        parent::setUp();

        $this->context = new BasicContext();
        $this->prepareTestShopConfiguration();
    }

    public function tearDown(): void
    {
        $this->cleanUpTestData();

        parent::tearDown();
    }

    public function testGetModuleIds(): void
    {
        $this->assertSame(
            [$this->activeModuleId],
            $this->get(ActiveModulesDataProviderInterface::class)->getModuleIds()
        );
    }

    public function testGetModuleIdsUsesCacheIfItExists(): void
    {
        $cache = $this->getDummyCache(['active_module_ids' => ['cachedModuleId']]);

        $activeModulesDataProvider = $this->getActiveModulesDataProviderWithCache($cache);

        $this->assertSame(
            ['cachedModuleId'],
            $activeModulesDataProvider->getModuleIds()
        );
    }

    public function testGetModuleIdsPopulatesCacheIfItDoesNotExist(): void
    {
        $cache = $this->getDummyCache();
        $activeModulesDataProvider = $this->getActiveModulesDataProviderWithCache($cache);

        $this->assertSame(
            [$this->activeModuleId],
            $activeModulesDataProvider->getModuleIds()
        );

        $this->assertSame(
            [$this->activeModuleId],
            $cache->get('active_module_ids', fn (): array => ['notFromCache'])
        );
    }

    public function testGetModulePathsWillReturnSourcePathForActiveModule(): void
    {
        $this->assertEquals(
            [
                $this->activeModuleId => Path::join($this->context->getShopRootPath(), $this->activeModuleSource),
            ],
            $this->get(ActiveModulesDataProviderInterface::class)->getModulePaths()
        );
    }

    #[Group('cache')]
    public function testGetModulePathsUsesCacheIfItExists(): void
    {
        $cache = $this->getDummyCache(['absolute_module_paths' => ['moduleId' => 'somePath']]);

        $activeModulesDataProvider = $this->getActiveModulesDataProviderWithCache($cache);

        $this->assertEquals(
            ['moduleId' => 'somePath'],
            $activeModulesDataProvider->getModulePaths()
        );
    }

    public function testGetModulePathsUsesCacheIfItDoesNotExist(): void
    {
        $activeModulesDataProvider = $this->getActiveModulesDataProviderWithCache($this->getDummyCache());

        $this->assertEquals(
            [
                $this->activeModuleId => Path::join($this->context->getShopRootPath(), $this->activeModuleSource),
            ],
            $activeModulesDataProvider->getModulePaths()
        );
    }

    public function testGetControllers(): void
    {
        $activeModulesDataProvider =
            $this->getActiveModulesDataProviderWithCache($this->get(ModuleCacheInterface::class));

        $this->assertEquals(
            [
                new Controller('activeController1', 'activeControllerNamespace1'),
                new Controller('activeController2', 'activeControllerNamespace2'),
            ],
            $activeModulesDataProvider->getControllers()
        );
    }

    public function testGetModuleClassExtensionsIfCacheDoesNotExist(): void
    {
        $activeModulesDataProvider =
            $this->getActiveModulesDataProviderWithCache($this->get(ModuleCacheInterface::class));

        $this->assertEquals(
            [
                'Vendor\TestModule\ShopClass'        => ['moduleExtensionClassName1'],
                'Vendor\TestModule\AnotherShopClass' => ['moduleExtensionClassName2'],
            ],
            $activeModulesDataProvider->getClassExtensions()
        );
    }

    public function testGetModuleClassExtensionsUsesCacheIfItExists(): void
    {
        $cache = $this->getDummyCache([
            'module_class_extensions' =>
                [
                    'shopClassCache'        => ['moduleExtensionClassName1'],
                    'anotherShopClassCache' => ['moduleExtensionClassName2'],
                ]
        ]);

        $activeModulesDataProvider = $this->getActiveModulesDataProviderWithCache($cache);

        $this->assertEquals(
            [
                'shopClassCache'        => ['moduleExtensionClassName1'],
                'anotherShopClassCache' => ['moduleExtensionClassName2'],
            ],
            $activeModulesDataProvider->getClassExtensions()
        );
    }

    public function testGlobalEntriesAreTaggedWithAllModulesTag(): void
    {
        /** @var ActiveModulesDataProviderInterface $activeModulesDataProvider */
        $activeModulesDataProvider = $this->get(ActiveModulesDataProviderInterface::class);
        $activeModulesDataProvider->getModuleIds();
        $activeModulesDataProvider->getModulePaths();
        $activeModulesDataProvider->getControllers();
        $activeModulesDataProvider->getClassExtensions();

        /** @var ModuleCacheInterface $cache */
        $cache = $this->get(ModuleCacheInterface::class);
        $cache->invalidateTags([ModuleCacheTag::ALL_MODULES]);

        foreach (['active_module_ids', 'absolute_module_paths', 'controllers', 'module_class_extensions'] as $key) {
            $this->assertSame(
                ['recomputed'],
                $cache->get($key, fn (): array => ['recomputed'], [ModuleCacheTag::ALL_MODULES]),
                "Cache entry '$key' should be invalidated"
            );
        }

        $cache->invalidateTags([ModuleCacheTag::ALL_MODULES]);
    }

    public function testClassExtensionsCacheIsInvalidatedWhenChainChanges(): void
    {
        /** @var ActiveModulesDataProviderInterface $activeModulesDataProvider */
        $activeModulesDataProvider = $this->get(ActiveModulesDataProviderInterface::class);
        $this->assertArrayHasKey('Vendor\TestModule\AnotherShopClass', $activeModulesDataProvider->getClassExtensions());

        $this->get(ClassExtensionsChainDaoInterface::class)->saveChain(
            1,
            new ClassExtensionsChain(['Vendor\TestModule\ShopClass' => ['moduleExtensionClassName1']])
        );

        $this->assertArrayNotHasKey('Vendor\TestModule\AnotherShopClass', $activeModulesDataProvider->getClassExtensions());
    }

    private function prepareTestShopConfiguration(): void
    {
        $activeModule = new ModuleConfiguration();
        $activeModule
            ->setId($this->activeModuleId)
            ->setModuleSource($this->activeModuleSource)
            ->addController(new Controller('activeController1', 'activeControllerNamespace1'))
            ->addController(new Controller('activeController2', 'activeControllerNamespace2'))
            ->addClassExtension(new ClassExtension('Vendor\TestModule\ShopClass', 'moduleExtensionClassName1'))
            ->addClassExtension(
                new ClassExtension(
                    'Vendor\TestModule\AnotherShopClass',
                    'moduleExtensionClassName2'
                )
            );

        $chain = new ClassExtensionsChain();
        $chain->addExtension(new ClassExtension('Vendor\TestModule\ShopClass', 'moduleExtensionClassName1'));
        $chain->addExtension(new ClassExtension('Vendor\TestModule\AnotherShopClass', 'moduleExtensionClassName2'));
        $chain->setChain([
            'Vendor\TestModule\ShopClass'        => ['moduleExtensionClassName1'],
            'Vendor\TestModule\AnotherShopClass' => ['moduleExtensionClassName2'],
        ]);

        $inactiveModule = new ModuleConfiguration();
        $inactiveModule
            ->setId($this->inactiveModuleId)
            ->setModuleSource($this->inactiveModuleSource)
            ->addController(new Controller('inactiveController', 'inactiveControllerNamespace'));

        /** @var ShopConfigurationDaoInterface $dao */
        $dao = $this->get(ShopConfigurationDaoInterface::class);
        $shopConfiguration = $dao->get(1);
        $shopConfiguration
            ->setClassExtensionsChain($chain)
            ->addModuleConfiguration($activeModule)
            ->addModuleConfiguration($inactiveModule);

        $dao->save($shopConfiguration, $this->context->getDefaultShopId());

        $this->get(ModuleActivationServiceInterface::class)
            ->activate($this->activeModuleId, $this->context->getDefaultShopId());
    }

    private function cleanUpTestData(): void
    {
        $this->get(ModuleActivationServiceInterface::class)
            ->deactivate($this->activeModuleId, $this->context->getDefaultShopId());
    }

    private function getActiveModulesDataProviderWithCache(ModuleCacheInterface $cache): ActiveModulesDataProvider
    {
        return new ActiveModulesDataProvider(
            $this->get(ModuleConfigurationDaoInterface::class),
            $this->get(ModulePathResolverInterface::class),
            $this->get(ContextInterface::class),
            $cache,
            $this->get(ActiveClassExtensionChainResolverInterface::class)
        );
    }

    private function getDummyCache(array $data = []): ModuleCacheInterface
    {
        return new class($data) implements ModuleCacheInterface {
            /**
             * @param array<string, array> $data
             */
            public function __construct(private array $data)
            {
            }

            public function get(string $key, callable $callback, array $tags = []): array
            {
                return $this->data[$key] ??= $callback();
            }

            public function invalidateTags(array $tags): void
            {
            }
        };
    }
}
