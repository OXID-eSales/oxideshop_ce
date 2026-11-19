<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Framework\Theme\Command;

use OxidEsales\Eshop\Core\Registry;
use OxidEsales\EshopCommunity\Core\Di\ContainerFacade;
use OxidEsales\EshopCommunity\Internal\Framework\Database\QueryBuilderFactoryInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Module\Cache\ModuleCacheServiceInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Templating\Cache\TemplateCacheServiceInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Command\ThemeActivateCommand;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Event\ThemeActivatedEvent;
use OxidEsales\EshopCommunity\Internal\Transition\Adapter\ShopAdapterInterface;
use OxidEsales\EshopCommunity\Tests\ContainerTrait;
use OxidEsales\EshopCommunity\Tests\Integration\IntegrationTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class ThemeActivateCommandTest extends IntegrationTestCase
{
    use ContainerTrait;

    private string $fixtureDirectory = __DIR__ . '/Fixtures';

    private string $themeId = 'testTheme';
    private string $childThemeId = 'testChildTheme';
    private array $originalConfig;

    public function setUp(): void
    {
        parent::setUp();
        $this->saveOriginalConfig();
        $this->setShopFixtures();
    }

    public function tearDown(): void
    {
        $this->restoreOriginalConfig();
        parent::tearDown();
    }

    public function testThemeActivationOnSuccess(): void
    {
        $arguments = ['theme-id' => $this->themeId];

        $themeActivateCommand = $this->getCommandObject();
        $commandTester = new CommandTester($themeActivateCommand);

        $commandTester->execute($arguments);
        $this->assertSame($this->themeId, $this->getActiveTheme());
        $this->assertSame(Command::SUCCESS, $commandTester->getStatusCode());
    }

    public function testThemeAlreadyActivated(): void
    {
        $arguments = ['theme-id' => $this->themeId];

        $themeActivateCommand = $this->getCommandObject();
        $commandTester = new CommandTester($themeActivateCommand);
        $commandTester->execute($arguments);
        $commandTester->execute($arguments); //running twice is important

        $this->assertStringContainsString(
            sprintf('Theme - "%s" is already active.', $this->themeId),
            $commandTester->getDisplay()
        );
        $this->assertSame(Command::SUCCESS, $commandTester->getStatusCode());
    }

    public function testForceSynchronizesSettingsOfActiveTheme(): void
    {
        $commandTester = new CommandTester($this->getCommandObject());
        $commandTester->execute(['theme-id' => $this->themeId]);
        $this->removeThemeSetting($this->themeId, 'sTestThemeSetting');

        $commandTester->execute(['theme-id' => $this->themeId, '--force' => true]);

        $this->assertSame('default-value', $this->getThemeSettingValue($this->themeId, 'sTestThemeSetting'));
        $this->assertSame(Command::SUCCESS, $commandTester->getStatusCode());
    }

    public function testActiveThemeIsNotActivatedAgainWithoutForce(): void
    {
        $arguments = ['theme-id' => $this->themeId];
        $commandTester = new CommandTester($this->getCommandObject());
        $commandTester->execute($arguments);
        $this->removeThemeSetting($this->themeId, 'sTestThemeSetting');

        $commandTester->execute($arguments);

        $this->assertFalse($this->getThemeSettingValue($this->themeId, 'sTestThemeSetting'));
    }

    public function testParentAndChildActivationSynchronizesSettingsOfBothThemes(): void
    {
        $commandTester = new CommandTester($this->getCommandObject());
        $commandTester->execute(['theme-id' => $this->childThemeId]);
        $this->removeThemeSetting($this->themeId, 'sTestThemeSetting');
        $this->removeThemeSetting($this->childThemeId, 'sTestChildThemeSetting');

        $commandTester->execute(['theme-id' => $this->themeId]);
        $commandTester->execute(['theme-id' => $this->childThemeId]);

        $this->assertSame('default-value', $this->getThemeSettingValue($this->themeId, 'sTestThemeSetting'));
        $this->assertSame(
            'child-default-value',
            $this->getThemeSettingValue($this->childThemeId, 'sTestChildThemeSetting')
        );
        $this->assertSame($this->themeId, $this->getActiveTheme());
        $this->assertSame($this->childThemeId, Registry::getConfig()->getConfigParam('sCustomTheme'));
    }

    public function testForceInvalidatesCaches(): void
    {
        $templateCacheService = $this->createMock(TemplateCacheServiceInterface::class);
        $templateCacheService->expects($this->once())->method('invalidateTemplateCache');
        $moduleCacheService = $this->createMock(ModuleCacheServiceInterface::class);
        $moduleCacheService->expects($this->once())->method('invalidateAll');
        $command = new ThemeActivateCommand(
            $this->get(ShopAdapterInterface::class),
            $templateCacheService,
            $moduleCacheService
        );
        Registry::getConfig()->setConfigParam('sTheme', $this->themeId);

        (new CommandTester($command))->execute(['theme-id' => $this->themeId, '--force' => true]);
    }

    public function testForceDispatchesThemeActivatedEvent(): void
    {
        $dispatchedEvent = null;
        ContainerFacade::get(EventDispatcherInterface::class)->addListener(
            ThemeActivatedEvent::class,
            function (ThemeActivatedEvent $event) use (&$dispatchedEvent): void {
                $dispatchedEvent = $event;
            }
        );
        Registry::getConfig()->setConfigParam('sTheme', $this->themeId);

        (new CommandTester($this->getCommandObject()))->execute(['theme-id' => $this->themeId, '--force' => true]);

        $this->assertInstanceOf(ThemeActivatedEvent::class, $dispatchedEvent);
        $this->assertSame($this->themeId, $dispatchedEvent->getThemeId());
        $this->assertSame(Registry::getConfig()->getShopId(), $dispatchedEvent->getShopId());
    }

    public function testNonExistingThemeActivation(): void
    {
        $nonExistingThemeId = 'some-theme-id';
        $arguments = ['theme-id' => $nonExistingThemeId];

        $themeActivateCommand = $this->getCommandObject();
        $commandTester = new CommandTester($themeActivateCommand);
        $commandTester->execute($arguments);

        $this->assertStringContainsString(
            sprintf('Theme - "%s" not found.', $nonExistingThemeId),
            $commandTester->getDisplay()
        );
        $this->assertSame('absolute-dummy-value', $this->getActiveTheme());
        $this->assertSame(Command::FAILURE, $commandTester->getStatusCode());
    }

    private function getCommandObject(): ThemeActivateCommand
    {
        return $this->get(ThemeActivateCommand::class);
    }

    private function getActiveTheme(): string
    {
        return Registry::getConfig()->getConfigParam('sTheme');
    }

    private function removeThemeSetting(string $themeId, string $name): void
    {
        $this->get(QueryBuilderFactoryInterface::class)
            ->create()
            ->delete('oxconfig')
            ->where('oxmodule = :module')
            ->andWhere('oxvarname = :name')
            ->setParameters(['module' => "theme:$themeId", 'name' => $name])
            ->execute();
    }

    private function getThemeSettingValue(string $themeId, string $name): mixed
    {
        return $this->get(QueryBuilderFactoryInterface::class)
            ->create()
            ->select('oxvarvalue')
            ->from('oxconfig')
            ->where('oxmodule = :module')
            ->andWhere('oxvarname = :name')
            ->setParameters(['module' => "theme:$themeId", 'name' => $name])
            ->execute()
            ->fetchOne();
    }

    private function setShopFixtures(): void
    {
        Registry::getConfig()->reinitialize();
        Registry::getConfig()->setConfigParam('sShopDir', "$this->fixtureDirectory/shop/source/");
        Registry::getConfig()->setConfigParam('sTheme', 'absolute-dummy-value');
        Registry::getConfig()->setConfigParam('sCustomTheme', '');
    }

    private function saveOriginalConfig(): void
    {
        $this->originalConfig = [
            'sShopDir' => Registry::getConfig()->getConfigParam('sShopDir'),
            'sTheme' => Registry::getConfig()->getConfigParam('sTheme'),
            'sCustomTheme' => Registry::getConfig()->getConfigParam('sCustomTheme'),
        ];
    }

    private function restoreOriginalConfig(): void
    {
        Registry::getConfig()->reinitialize();
        foreach ($this->originalConfig as $name => $value) {
            Registry::getConfig()->setConfigParam($name, $value);
        }
    }
}
