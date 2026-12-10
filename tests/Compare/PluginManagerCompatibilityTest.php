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

namespace Mimmi20Test\Mezzio\Navigation\LaminasView\Compare;

use Laminas\ServiceManager\AbstractSingleInstancePluginManager;
use Laminas\ServiceManager\Exception\ContainerModificationsNotAllowedException;
use Laminas\ServiceManager\Exception\CyclicAliasException;
use Laminas\ServiceManager\Exception\InvalidServiceException;
use Laminas\ServiceManager\Exception\ServiceNotFoundException;
use Laminas\ServiceManager\Factory\InvokableFactory;
use Laminas\ServiceManager\ServiceManager;
use Laminas\ServiceManager\Test\CommonPluginManagerTrait;
use Laminas\View\ConfigProvider as LaminasViewConfigProvider;
use Mezzio\Helper\ServerUrlHelper as BaseServerUrlHelper;
use Mezzio\Helper\UrlHelper as BaseUrlHelper;
use Mezzio\LaminasView\ConfigProvider as MezzioLaminasViewConfigProvider;
use Mezzio\Router\RouterInterface;
use Mimmi20\Mezzio\Navigation\LaminasView\ConfigProvider;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Breadcrumbs;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Links;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Menu;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Navigation\PluginManager;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Sitemap;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\ViewHelperInterface;
use Mimmi20\Mezzio\Navigation\Page\PageFactory;
use Mimmi20\Mezzio\Navigation\Page\PageFactoryInterface;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\TestCase;

/** @phpstan-import-type ServiceManagerConfiguration from ServiceManager */
#[Group(name: 'Compatibility')]
final class PluginManagerCompatibilityTest extends TestCase
{
    use CommonPluginManagerTrait;

    /**
     * @throws Exception
     * @throws ContainerModificationsNotAllowedException
     * @throws CyclicAliasException
     * @throws ServiceNotFoundException
     * @throws InvalidServiceException
     */
    public function testDefaultHelpersAreRegistered(): void
    {
        $manager = self::getPluginManager();

        self::assertInstanceOf(Breadcrumbs::class, $manager->get('breadcrumbs'));
        self::assertInstanceOf(Links::class, $manager->get('links'));
        self::assertInstanceOf(Menu::class, $manager->get('menu'));
        self::assertInstanceOf(Sitemap::class, $manager->get('sitemap'));
    }

    /**
     * @param ServiceManagerConfiguration $config
     *
     * @return AbstractSingleInstancePluginManager<ViewHelperInterface>
     *
     * @throws ContainerModificationsNotAllowedException
     * @throws CyclicAliasException
     * @throws InvalidServiceException
     */
    #[Override]
    protected static function getPluginManager(array $config = []): AbstractSingleInstancePluginManager
    {
        $provider = new ConfigProvider();

        $sm = new ServiceManager();
        $sm->configure((new LaminasViewConfigProvider())->getDependencies());
        $sm->configure((new MezzioLaminasViewConfigProvider())->getDependencies());
        $sm->configure($provider->getDependencyConfig());
        $sm->setFactory(PageFactory::class, InvokableFactory::class);
        $sm->setAlias(PageFactoryInterface::class, PageFactory::class);
        $sm->setFactory(BaseServerUrlHelper::class, InvokableFactory::class);
        $sm->setFactory(
            BaseUrlHelper::class,
            static fn (): BaseUrlHelper => new BaseUrlHelper(
                (new self('router'))->createStub(RouterInterface::class),
            ),
        );
        $sm->setService(
            'config',
            [
                'view_helpers' => $provider->getViewHelperConfig(),
                'templates' => [],
            ],
        );

        return new PluginManager($sm, $config);
    }

    /** @throws void */
    #[Override]
    protected function getInstanceOf(): string
    {
        return ViewHelperInterface::class;
    }
}
