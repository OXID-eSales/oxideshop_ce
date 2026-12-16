<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests;

use OxidEsales\EshopCommunity\Internal\Framework\DIContainer\ContainerBuilder;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\BasicContextInterface;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;
use OxidEsales\EshopCommunity\Tests\Unit\Internal\BasicContextStub;
use OxidEsales\EshopCommunity\Tests\Unit\Internal\ContextStub;
use Symfony\Component\DependencyInjection\ContainerBuilder as SymfonyContainerBuilder;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;

/**
 * @internal
 */
class TestContainerFactory
{
    /**
     * @var BasicContextStub
     */
    private $context;

    private string $projectConfigurationDirectory;

    public function __construct()
    {
        $this->projectConfigurationDirectory = $this->createProjectConfigurationDirectory();
        $this->context = $this->getContextStub();
    }

    public function create(): SymfonyContainerBuilder
    {
        $containerBuilder = new ContainerBuilder($this->context);

        $container = $containerBuilder->getContainer();
        $container = $this->setAllServicesAsPublic($container);
        $container = $this->setBasicContextStub($container);
        $container = $this->setContextStub($container);

        return $container;
    }

    private function setAllServicesAsPublic(SymfonyContainerBuilder $container): SymfonyContainerBuilder
    {
        foreach ($container->getDefinitions() as $definition) {
            $definition->setPublic(true);
        }

        return $container;
    }

    private function setBasicContextStub(SymfonyContainerBuilder $container): SymfonyContainerBuilder
    {
        $container->set(BasicContextInterface::class, $this->context);
        $container->autowire(BasicContextInterface::class, BasicContextStub::class);

        return $container;
    }

    private function setContextStub(SymfonyContainerBuilder $container): SymfonyContainerBuilder
    {
        $container->set(ContextInterface::class, $this->context);
        $container->autowire(ContextInterface::class, ContextStub::class);

        return $container;
    }

    private function getContextStub(): ContextStub
    {
        $context = new ContextStub();
        $context->setProjectConfigurationDirectory($this->getTestProjectConfigurationDirectory());

        return $context;
    }

    private function createProjectConfigurationDirectory(): string
    {
        $directory = Path::join(sys_get_temp_dir(), uniqid('oxid-test-configuration-', true));
        (new Filesystem())->mkdir($directory);
        register_shutdown_function(fn() => (new Filesystem())->remove($directory));

        return $directory;
    }

    public function getTestProjectConfigurationDirectory(): string
    {
        return $this->projectConfigurationDirectory . '/';
    }
}
