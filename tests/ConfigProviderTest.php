<?php

/**
 * This file is part of the mimmi20/mezzio-navigation-laminasviewrenderer package.
 *
 * Copyright (c) 2020-2026, Thomas Mueller <mimmi20@live.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Mimmi20Test\Mezzio\Navigation\LaminasView;

use Mezzio\LaminasView\ServerUrlHelper;
use Mezzio\LaminasView\UrlHelper;
use Mimmi20\Mezzio\Navigation\LaminasView\ConfigProvider;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\ContainerParser;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\ContainerParserInterface;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\ConvertToPages;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\ConvertToPagesInterface;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\FindRoot;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\FindRootInterface;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\Htmlify;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\HtmlifyInterface;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Breadcrumbs;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Links;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Menu;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Navigation;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Navigation\PluginManager;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Sitemap;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\TestCase;

final class ConfigProviderTest extends TestCase
{
    /** @throws Exception */
    public function testProviderDefinesExpectedFactoryServices(): void
    {
        $viewHelperConfig = (new ConfigProvider())->getViewHelperConfig();
        self::assertIsArray($viewHelperConfig);
        self::assertCount(2, $viewHelperConfig);

        self::assertArrayHasKey('factories', $viewHelperConfig);
        $factories = $viewHelperConfig['factories'];
        self::assertIsArray($factories);
        self::assertCount(7, $factories);
        self::assertArrayHasKey(Breadcrumbs::class, $factories);
        self::assertArrayHasKey(Links::class, $factories);
        self::assertArrayHasKey(Menu::class, $factories);
        self::assertArrayHasKey(Navigation::class, $factories);
        self::assertArrayHasKey(Sitemap::class, $factories);
        self::assertArrayHasKey(UrlHelper::class, $factories);
        self::assertArrayHasKey(ServerUrlHelper::class, $factories);

        self::assertArrayHasKey('aliases', $viewHelperConfig);
        $aliases = $viewHelperConfig['aliases'];
        self::assertIsArray($aliases);
        self::assertCount(13, $aliases);
        self::assertArrayHasKey('breadcrumbs', $aliases);
        self::assertArrayHasKey('links', $aliases);
        self::assertArrayHasKey('menu', $aliases);
        self::assertArrayHasKey('navigation', $aliases);
        self::assertArrayHasKey('Navigation', $aliases);
        self::assertArrayHasKey('sitemap', $aliases);
    }

    /** @throws Exception */
    public function testProviderDefinesExpectedFactoryServices2(): void
    {
        $dependencyConfig = (new ConfigProvider())->getDependencyConfig();
        self::assertIsArray($dependencyConfig);
        self::assertCount(2, $dependencyConfig);

        self::assertArrayHasKey('factories', $dependencyConfig);
        $factories = $dependencyConfig['factories'];
        self::assertIsArray($factories);
        self::assertCount(6, $factories);
        self::assertArrayHasKey(ContainerParser::class, $factories);
        self::assertArrayHasKey(ConvertToPages::class, $factories);
        self::assertArrayHasKey(PluginManager::class, $factories);
        self::assertArrayHasKey(FindRoot::class, $factories);
        self::assertArrayHasKey(Htmlify::class, $factories);

        self::assertArrayHasKey('aliases', $dependencyConfig);
        $aliases = $dependencyConfig['aliases'];
        self::assertIsArray($aliases);
        self::assertCount(5, $aliases);
        self::assertArrayHasKey(ContainerParserInterface::class, $aliases);
        self::assertArrayHasKey(ConvertToPagesInterface::class, $aliases);
        self::assertArrayHasKey(FindRootInterface::class, $aliases);
        self::assertArrayHasKey(HtmlifyInterface::class, $aliases);
    }

    /** @throws Exception */
    public function testInvocationReturnsArrayWithDependencies(): void
    {
        $config = (new ConfigProvider())();

        self::assertIsArray($config);
        self::assertCount(2, $config);
        self::assertArrayHasKey('view_helpers', $config);
        self::assertArrayHasKey('dependencies', $config);

        $viewHelperConfig = $config['view_helpers'];
        self::assertIsArray($viewHelperConfig);
        self::assertCount(2, $viewHelperConfig);

        self::assertArrayHasKey('factories', $viewHelperConfig);
        $factories = $viewHelperConfig['factories'];
        self::assertIsArray($factories);
        self::assertCount(7, $factories);
        self::assertArrayHasKey(Breadcrumbs::class, $factories);
        self::assertArrayHasKey(Links::class, $factories);
        self::assertArrayHasKey(Menu::class, $factories);
        self::assertArrayHasKey(Navigation::class, $factories);
        self::assertArrayHasKey(Sitemap::class, $factories);
        self::assertArrayHasKey(UrlHelper::class, $factories);
        self::assertArrayHasKey(ServerUrlHelper::class, $factories);

        self::assertArrayHasKey('aliases', $viewHelperConfig);
        $aliases = $viewHelperConfig['aliases'];
        self::assertIsArray($aliases);
        self::assertCount(13, $aliases);
        self::assertArrayHasKey('breadcrumbs', $aliases);
        self::assertArrayHasKey('links', $aliases);
        self::assertArrayHasKey('menu', $aliases);
        self::assertArrayHasKey('navigation', $aliases);
        self::assertArrayHasKey('Navigation', $aliases);
        self::assertArrayHasKey('sitemap', $aliases);

        $dependencyConfig = $config['dependencies'];
        self::assertIsArray($dependencyConfig);
        self::assertCount(2, $dependencyConfig);

        self::assertArrayHasKey('factories', $dependencyConfig);
        $factories = $dependencyConfig['factories'];
        self::assertIsArray($factories);
        self::assertCount(6, $factories);
        self::assertArrayHasKey(ContainerParser::class, $factories);
        self::assertArrayHasKey(ConvertToPages::class, $factories);
        self::assertArrayHasKey(PluginManager::class, $factories);
        self::assertArrayHasKey(FindRoot::class, $factories);
        self::assertArrayHasKey(Htmlify::class, $factories);

        self::assertArrayHasKey('aliases', $dependencyConfig);
        $aliases = $dependencyConfig['aliases'];
        self::assertIsArray($aliases);
        self::assertCount(5, $aliases);
        self::assertArrayHasKey(ContainerParserInterface::class, $aliases);
        self::assertArrayHasKey(ConvertToPagesInterface::class, $aliases);
        self::assertArrayHasKey(FindRootInterface::class, $aliases);
        self::assertArrayHasKey(HtmlifyInterface::class, $aliases);
    }
}
