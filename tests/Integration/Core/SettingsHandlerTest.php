<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Core;

use OxidEsales\Eshop\Core\SettingsHandler;
use OxidEsales\EshopCommunity\Internal\Framework\Database\QueryBuilderFactoryInterface;
use OxidEsales\EshopCommunity\Tests\ContainerTrait;
use OxidEsales\EshopCommunity\Tests\Integration\IntegrationTestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Psr\Log\LoggerInterface;

final class SettingsHandlerTest extends IntegrationTestCase
{
    use ContainerTrait;

    private string $themeId = 'testSettingsHandlerTheme';
    private string $settingName = 'testSetting';

    public function testTypeChangeReplacesValueWithThemeValue(): void
    {
        $this->runSettingsHandler('bool', '1');

        $this->runSettingsHandler('select', 'none');

        $this->assertSame(['select', 'none'], $this->getStoredSetting());
    }

    public function testUnchangedTypeKeepsStoredValue(): void
    {
        $this->runSettingsHandler('str', 'theme-value');
        $this->storeSettingValue('customised-value');

        $this->runSettingsHandler('str', 'theme-value');

        $this->assertSame(['str', 'customised-value'], $this->getStoredSetting());
    }

    #[RunInSeparateProcess]
    public function testTypeChangeLogsWarning(): void
    {
        $this->runSettingsHandler('bool', '1');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with(
                $this->anything(),
                $this->callback(
                    fn(array $context): bool => $context['themeId'] === $this->themeId
                        && $context['settingName'] === $this->settingName
                        && $context['previousType'] === 'bool'
                        && $context['type'] === 'select'
                )
            );
        $this->replaceLogger($logger);

        $this->runSettingsHandler('select', 'none');
    }

    #[RunInSeparateProcess]
    public function testUnchangedTypeDoesNotLogWarning(): void
    {
        $this->runSettingsHandler('str', 'theme-value');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('warning');
        $this->replaceLogger($logger);

        $this->runSettingsHandler('str', 'theme-value');
    }

    private function replaceLogger(LoggerInterface $logger): void
    {
        $this->createContainer();
        $this->container->set(LoggerInterface::class, $logger);
        $this->container->autowire(LoggerInterface::class, LoggerInterface::class);
        $this->attachContainerToContainerFactory();
    }

    private function runSettingsHandler(string $type, string $value): void
    {
        $theme = new class ($this->themeId, $this->settingName, $type, $value) {
            public function __construct(
                private readonly string $id,
                private readonly string $settingName,
                private readonly string $type,
                private readonly string $value
            ) {
            }

            public function getId(): string
            {
                return $this->id;
            }

            public function getInfo(string $name): array
            {
                return [
                    [
                        'group' => 'display',
                        'name' => $this->settingName,
                        'type' => $this->type,
                        'value' => $this->value,
                    ],
                ];
            }
        };

        oxNew(SettingsHandler::class)->setModuleType('theme')->run($theme);
    }

    private function storeSettingValue(string $value): void
    {
        $this->get(QueryBuilderFactoryInterface::class)
            ->create()
            ->update('oxconfig')
            ->set('oxvarvalue', ':value')
            ->where('oxmodule = :module')
            ->andWhere('oxvarname = :name')
            ->setParameters(['value' => $value, 'module' => "theme:$this->themeId", 'name' => $this->settingName])
            ->execute();
    }

    /**
     * @return string[]
     */
    private function getStoredSetting(): array
    {
        return array_values(
            $this->get(QueryBuilderFactoryInterface::class)
                ->create()
                ->select('oxvartype', 'oxvarvalue')
                ->from('oxconfig')
                ->where('oxmodule = :module')
                ->andWhere('oxvarname = :name')
                ->setParameters(['module' => "theme:$this->themeId", 'name' => $this->settingName])
                ->execute()
                ->fetchAssociative()
        );
    }
}
