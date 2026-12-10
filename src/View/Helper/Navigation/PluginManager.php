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

namespace Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Navigation;

use Laminas\ServiceManager\AbstractSingleInstancePluginManager;
use Laminas\ServiceManager\ServiceManager;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Breadcrumbs;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\BreadcrumbsFactory;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Links;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\LinksFactory;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Menu;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\MenuFactory;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Sitemap;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\SitemapFactory;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\ViewHelperInterface;
use Psr\Container\ContainerInterface;

use function array_replace_recursive;

/**
 * Plugin manager implementation for navigation helpers
 *
 * Enforces that helpers retrieved are instances of
 * {@link ViewHelperInterface}. Additionally, it registers a number of default
 * helpers.
 *
 * @extends AbstractSingleInstancePluginManager<ViewHelperInterface>
 * @phpstan-import-type ServiceManagerConfiguration from ServiceManager
 */
final class PluginManager extends AbstractSingleInstancePluginManager
{
    /**
     * Default configuration
     */
    private const array CONFIG = [
        'aliases' => [
            'breadcrumbs' => Breadcrumbs::class,
            'links' => Links::class,
            'menu' => Menu::class,
            'sitemap' => Sitemap::class,
        ],
        'factories' => [
            Breadcrumbs::class => BreadcrumbsFactory::class,
            Links::class => LinksFactory::class,
            Menu::class => MenuFactory::class,
            Sitemap::class => SitemapFactory::class,
        ],
    ];

    /** @var class-string<ViewHelperInterface> */
    protected string $instanceOf = ViewHelperInterface::class;

    /**
     * Merges the provided configuration with the default configuration.
     *
     * @param ServiceManagerConfiguration $config
     *
     * @throws void
     */
    public function __construct(ContainerInterface $creationContext, array $config = [])
    {
        // phpcs:disable SlevomatCodingStandard.PHP.RequireExplicitAssertion.RequiredExplicitAssertion -- ServiceManagerConfiguration is a type alias, not a class
        /** @var ServiceManagerConfiguration $config */
        $config = array_replace_recursive(self::CONFIG, $config);
        // phpcs:enable SlevomatCodingStandard.PHP.RequireExplicitAssertion.RequiredExplicitAssertion

        parent::__construct($creationContext, $config);
    }
}
