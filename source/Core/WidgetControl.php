<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

namespace OxidEsales\EshopCommunity\Core;

use OxidEsales\Eshop\Application\Component\Widget\WidgetController;
use OxidEsales\Eshop\Core\Exception\RoutingException;
use OxidEsales\Eshop\Core\Registry;
use OxidEsales\EshopCommunity\Core\Di\ContainerFacade;
use OxidEsales\EshopCommunity\Internal\Framework\Http\Exception\RequestTerminationInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Templating\TemplateRendererBridgeInterface;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class WidgetControl extends \OxidEsales\Eshop\Core\ShopControl
{
    protected bool $skipMaintenanceTasks = true;

    public function buildResponse(string $controllerKey, string $function): Response
    {
        try {
            return $this->processWidget($controllerKey, $function, [], $this->getRequestedViewsChain());
        } catch (RoutingException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            return $this->handleWidgetException($exception);
        }
    }

    public function buildIncludedWidgetResponse(string $controllerKey, array $parameters, array $viewsChain): Response
    {
        try {
            return $this->processWidget($controllerKey, '', $parameters, $viewsChain);
        } catch (Throwable $exception) {
            return $this->handleWidgetException($exception);
        }
    }

    protected function initializeViewObject($class, $function, $parameters = null, $viewsChain = null)
    {
        $widget = parent::initializeViewObject($class, $function, $parameters);
        if (!empty($parameters['oxwtemplate'])) {
            $widget->setTemplateName($parameters['oxwtemplate']);
        }

        return $widget;
    }

    private function processWidget(
        string $controllerKey,
        string $function,
        array $parameters,
        array $viewsChain,
    ): Response {
        $config = Registry::getConfig();
        $config->init();
        $widgetClass = $this->resolveControllerClass($controllerKey);
        if (!is_a($widgetClass, WidgetController::class, true)) {
            throw new RoutingException(sprintf('Controller "%s" is not a widget', $controllerKey));
        }

        $activeViewsCount = count($config->getActiveViewsList());
        try {
            $this->activateParentViews($viewsChain, $controllerKey);

            return $this->process($widgetClass, $function, $parameters);
        } finally {
            $this->restoreActiveViews($activeViewsCount);
        }
    }

    private function activateParentViews(array $viewsChain, string $widgetKey): void
    {
        $config = Registry::getConfig();
        $activeViewKeys = array_map('strtolower', $config->getActiveViewsIds());
        foreach ($viewsChain as $parentKey) {
            $parentClass = Registry::getControllerClassNameResolver()->getClassNameById($parentKey);
            if ($parentKey != $widgetKey && !in_array(strtolower($parentKey), $activeViewKeys) && $parentClass) {
                $parentView = oxNew($parentClass);
                $parentView->setClassKey($parentKey);
                $config->setActiveView($parentView);
            }
        }
    }

    private function restoreActiveViews(int $activeViewsCount): void
    {
        $config = Registry::getConfig();
        foreach (array_slice($config->getActiveViewsList(), $activeViewsCount) as $viewAddedByWidget) {
            $config->dropLastActiveView();
        }
        if ($config->getActiveViewsList() !== []) {
            ContainerFacade::get(TemplateRendererBridgeInterface::class)
                ->getTemplateRenderer()
                ->getTemplateEngine()
                ->addGlobal('oView', $config->getActiveView());
        }
    }

    private function handleWidgetException(Throwable $exception): Response
    {
        if ($exception instanceof RequestTerminationInterface || $this->isDebugMode()) {
            throw $exception;
        }

        Registry::getLogger()->error($exception->getMessage(), ['exception' => $exception]);

        return new Response();
    }

    private function getRequestedViewsChain(): array
    {
        $parentViews = (string) Registry::getRequest()->getRequestEscapedParameter('oxwparent');
        if ($parentViews === '') {
            return [];
        }

        return explode('|', $parentViews);
    }
}
