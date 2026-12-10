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

namespace Mimmi20Test\Mezzio\Navigation\LaminasView\View\Helper;

use Laminas\ServiceManager\Exception\InvalidServiceException;
use Laminas\ServiceManager\Exception\ServiceNotFoundException;
use Laminas\ServiceManager\ServiceManager;
use Laminas\Stdlib\Exception\DomainException;
use Laminas\View\Exception\InvalidArgumentException;
use Laminas\View\Exception\RuntimeException;
use Mimmi20\Mezzio\GenericAuthorization\AuthorizationInterface;
use Mimmi20\Mezzio\Navigation\ContainerInterface;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\ContainerParserInterface;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\HtmlifyInterface;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Breadcrumbs;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Menu;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\MenuInterface;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Navigation;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Navigation\PluginManager;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\ViewHelperInterface;
use Mimmi20\Mezzio\Navigation\Page\PageInterface;
use Mimmi20\Mezzio\Navigation\Page\Uri;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\TestCase;

use function assert;
use function sprintf;

final class NavigationTest extends TestCase
{
    /** @throws void */
    #[Override]
    protected function tearDown(): void
    {
        Navigation::setDefaultAuthorization();
        Navigation::setDefaultRole();
    }

    /** @throws Exception */
    public function testSetPluginManager(): void
    {
        $pluginManager = $this->createPluginManager();

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        self::assertNull($helper->getPluginManager());

        $helper->setPluginManager($pluginManager);

        self::assertSame($pluginManager, $helper->getPluginManager());
    }

    /** @throws Exception */
    public function testSetInjectAuthorization(): void
    {
        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        self::assertTrue($helper->getInjectAuthorization());

        $helper->setInjectAuthorization(injectAuthorization: false);

        self::assertFalse($helper->getInjectAuthorization());

        $helper->setInjectAuthorization();

        self::assertTrue($helper->getInjectAuthorization());
    }

    /** @throws Exception */
    public function testSetDefaultProxy(): void
    {
        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        self::assertSame('menu', $helper->getDefaultProxy());

        $helper->setDefaultProxy('links');

        self::assertSame('links', $helper->getDefaultProxy());
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     */
    public function testFindHelperWithoutPluginManager(): void
    {
        $proxy = 'menu';

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        self::assertNull($helper->findHelper($proxy, strict: false));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            sprintf('Failed to find plugin for %s, no PluginManager set', $proxy),
        );
        $this->expectExceptionCode(0);

        $helper->findHelper($proxy, strict: true);
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     */
    public function testFindHelperNotInPluginManager(): void
    {
        $proxy = 'foo';

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $pluginManager = $this->createPluginManager();
        $helper->setPluginManager($pluginManager);

        self::assertNull($helper->findHelper($proxy, strict: false));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(sprintf('Failed to find plugin for %s', $proxy));
        $this->expectExceptionCode(0);

        $helper->findHelper($proxy, strict: true);
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     */
    public function testFindHelperNotInPluginManager2(): void
    {
        $proxy = 'foo';

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $pluginManager = $this->createPluginManager();
        $helper->setPluginManager($pluginManager);

        self::assertNull($helper->findHelper($proxy, strict: false));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(sprintf('Failed to find plugin for %s', $proxy));
        $this->expectExceptionCode(0);

        $helper->findHelper($proxy);
    }

    /** @throws RuntimeException */
    public function testFindHelperExceptionInPluginManager(): void
    {
        $proxy     = 'menu';
        $exception = new ServiceNotFoundException('test');

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $pluginManager = $this->createPluginManager(
            factories: [Menu::class => static fn (): never => throw $exception],
        );
        $helper->setPluginManager($pluginManager);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(sprintf('Failed to load plugin for %s', $proxy));
        $this->expectExceptionCode(0);

        $helper->findHelper($proxy, strict: false);
    }

    /** @throws RuntimeException */
    #[TestWith(data: [true])]
    #[TestWith(data: [false])]
    public function testFindHelperExceptionInPluginManager4(bool $strict): void
    {
        $proxy     = 'menu';
        $exception = new InvalidServiceException('test');

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $pluginManager = $this->createPluginManager(
            factories: [Menu::class => static fn (): never => throw $exception],
        );
        $helper->setPluginManager($pluginManager);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(sprintf('Failed to load plugin for %s', $proxy));
        $this->expectExceptionCode(0);

        $helper->findHelper($proxy, strict: $strict);
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testFindHelper(): void
    {
        $proxy = 'menu';

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $container1 = self::createStub(ContainerInterface::class);
        $container2 = self::createStub(ContainerInterface::class);

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::once())
            ->method('parseContainer')
            ->with($container1)
            ->willReturn($container2);

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $menu    = $this->createMock(ViewHelperInterface::class);
        $matcher = self::exactly(4);
        $menu->expects($matcher)
            ->method('setContainer')
            ->willReturnCallback(
                static function (ContainerInterface | string | null $container = null) use ($matcher, $container2): void {
                    $invocation = $matcher->numberOfInvocations();

                    match ($invocation) {
                        1 => self::assertNull($container, (string) $invocation),
                        default => self::assertSame($container2, $container, (string) $invocation),
                    };
                },
            );
        $menu->expects(self::once())
            ->method('hasAuthorization')
            ->willReturn(false);
        $menu->expects(self::once())
            ->method('setAuthorization')
            ->with(null);
        $menu->expects(self::once())
            ->method('hasRoles')
            ->willReturn(false);

        $pluginManager = $this->createPluginManager(services: [Menu::class => $menu]);
        $helper->setPluginManager($pluginManager);
        $helper->setContainer($container1);

        self::assertSame($menu, $helper->findHelper($proxy, strict: false));
        self::assertSame($menu, $helper->findHelper($proxy, strict: true));
        self::assertSame($menu, $helper->findHelper($proxy));
    }

    /** @throws RuntimeException */
    public function testFindHelperWithRule(): void
    {
        $role  = 'test';
        $proxy = 'menu';

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $menu    = $this->createMock(ViewHelperInterface::class);
        $matcher = self::exactly(4);
        $menu->expects($matcher)
            ->method('setContainer')
            ->willReturnCallback(
                static function (ContainerInterface | string | null $container = null) use ($matcher): void {
                    $invocation = $matcher->numberOfInvocations();

                    match ($invocation) {
                        1 => self::assertNull($container, (string) $invocation),
                        default => self::assertInstanceOf(
                            \Mimmi20\Mezzio\Navigation\Navigation::class,
                            $container,
                            (string) $invocation,
                        ),
                    };
                },
            );
        $menu->expects(self::once())
            ->method('hasAuthorization')
            ->willReturn(false);
        $menu->expects(self::once())
            ->method('setAuthorization')
            ->with(null);
        $menu->expects(self::once())
            ->method('hasRoles')
            ->willReturn(false);
        $menu->expects(self::once())
            ->method('setRoles')
            ->with([$role]);

        $pluginManager = $this->createPluginManager(services: [Menu::class => $menu]);
        $helper->setPluginManager($pluginManager);
        $helper->setRoles([$role]);

        self::assertSame($menu, $helper->findHelper($proxy, strict: false));
        self::assertSame($menu, $helper->findHelper($proxy, strict: true));
        self::assertSame($menu, $helper->findHelper($proxy));
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testRenderExceptionInPluginManager(): void
    {
        $exception = new ServiceNotFoundException('test');
        $proxy     = 'menu';

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $pluginManager = $this->createPluginManager(factories: [
            Menu::class => static fn (): never => throw $exception,
        ]);
        $helper->setPluginManager($pluginManager);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(sprintf('Failed to load plugin for %s', $proxy));
        $this->expectExceptionCode(0);

        self::assertSame('', $helper->render());
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testRender(): void
    {
        $container = null;
        $rendered  = '';

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $menu    = $this->createMock(ViewHelperInterface::class);
        $matcher = self::exactly(2);
        $menu->expects($matcher)
            ->method('setContainer')
            ->willReturnCallback(
                static function (ContainerInterface | string | null $container = null) use ($matcher): void {
                    $invocation = $matcher->numberOfInvocations();

                    match ($invocation) {
                        1 => self::assertNull($container, (string) $invocation),
                        default => self::assertInstanceOf(
                            \Mimmi20\Mezzio\Navigation\Navigation::class,
                            $container,
                            (string) $invocation,
                        ),
                    };
                },
            );
        $menu->expects(self::once())
            ->method('hasAuthorization')
            ->willReturn(false);
        $menu->expects(self::once())
            ->method('setAuthorization')
            ->with(null);
        $menu->expects(self::once())
            ->method('hasRoles')
            ->willReturn(false);
        $menu->expects(self::once())
            ->method('render')
            ->with($container)
            ->willReturn($rendered);

        $pluginManager = $this->createPluginManager(services: [Menu::class => $menu]);
        $helper->setPluginManager($pluginManager);

        self::assertSame($rendered, $helper->render($container));
    }

    /**
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testRenderWithException(): void
    {
        $container = null;

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $menu    = $this->createMock(ViewHelperInterface::class);
        $matcher = self::exactly(2);
        $menu->expects($matcher)
            ->method('setContainer')
            ->willReturnCallback(
                static function (ContainerInterface | string | null $container = null) use ($matcher): void {
                    $invocation = $matcher->numberOfInvocations();

                    match ($invocation) {
                        1 => self::assertNull($container, (string) $invocation),
                        default => self::assertInstanceOf(
                            \Mimmi20\Mezzio\Navigation\Navigation::class,
                            $container,
                            (string) $invocation,
                        ),
                    };
                },
            );
        $menu->expects(self::once())
            ->method('hasAuthorization')
            ->willReturn(false);
        $menu->expects(self::once())
            ->method('setAuthorization')
            ->with(null);
        $menu->expects(self::once())
            ->method('hasRoles')
            ->willReturn(false);
        $menu->expects(self::once())
            ->method('render')
            ->with($container)
            ->willThrowException(new \Laminas\Stdlib\Exception\InvalidArgumentException('test'));

        $pluginManager = $this->createPluginManager(services: [Menu::class => $menu]);
        $helper->setPluginManager($pluginManager);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('test');
        $this->expectExceptionCode(0);

        $helper->render($container);
    }

    /**
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testRenderWithException2(): void
    {
        $container = null;

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $menu    = $this->createMock(ViewHelperInterface::class);
        $matcher = self::exactly(2);
        $menu->expects($matcher)
            ->method('setContainer')
            ->willReturnCallback(
                static function (ContainerInterface | string | null $container = null) use ($matcher): void {
                    $invocation = $matcher->numberOfInvocations();

                    match ($invocation) {
                        1 => self::assertNull($container, (string) $invocation),
                        default => self::assertInstanceOf(
                            \Mimmi20\Mezzio\Navigation\Navigation::class,
                            $container,
                            (string) $invocation,
                        ),
                    };
                },
            );
        $menu->expects(self::once())
            ->method('hasAuthorization')
            ->willReturn(false);
        $menu->expects(self::once())
            ->method('setAuthorization')
            ->with(null);
        $menu->expects(self::once())
            ->method('hasRoles')
            ->willReturn(false);
        $menu->expects(self::once())
            ->method('render')
            ->with($container)
            ->willThrowException(new DomainException('test'));

        $pluginManager = $this->createPluginManager(services: [Menu::class => $menu]);
        $helper->setPluginManager($pluginManager);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('test');
        $this->expectExceptionCode(0);

        $helper->render($container);
    }

    /** @throws void */
    public function testCallExceptionInPluginManager(): void
    {
        $exception = new ServiceNotFoundException('test');
        $proxy     = 'menu';

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $pluginManager = $this->createPluginManager(factories: [
            Menu::class => static fn (): never => throw $exception,
        ]);
        $helper->setPluginManager($pluginManager);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(sprintf('Failed to load plugin for %s', $proxy));
        $this->expectExceptionCode(0);

        $helper->{$proxy}();
    }

    /** @throws Exception */
    public function testCall(): void
    {
        $proxy     = 'menu';
        $rendered  = '';
        $arguments = null;

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $menu    = $this->createMock(MenuInterface::class);
        $matcher = self::exactly(2);
        $menu->expects($matcher)
            ->method('setContainer')
            ->willReturnCallback(
                static function (ContainerInterface | string | null $container = null) use ($matcher): void {
                    $invocation = $matcher->numberOfInvocations();

                    match ($invocation) {
                        1 => self::assertNull($container, (string) $invocation),
                        default => self::assertInstanceOf(
                            \Mimmi20\Mezzio\Navigation\Navigation::class,
                            $container,
                            (string) $invocation,
                        ),
                    };
                },
            );
        $menu->expects(self::once())
            ->method('hasAuthorization')
            ->willReturn(false);
        $menu->expects(self::once())
            ->method('setAuthorization')
            ->with(null);
        $menu->expects(self::once())
            ->method('hasRoles')
            ->willReturn(false);
        $menu->expects(self::once())
            ->method('__invoke')
            ->with($arguments)
            ->willReturn($rendered);

        $pluginManager = $this->createPluginManager(services: [Menu::class => $menu]);
        $helper->setPluginManager($pluginManager);

        self::assertSame($rendered, $helper->{$proxy}($arguments));
    }

    /** @throws Exception */
    public function testSetMaxDepth(): void
    {
        $maxDepth = 4;

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        self::assertNull($helper->getMaxDepth());

        $helper->setMaxDepth($maxDepth);

        self::assertSame($maxDepth, $helper->getMaxDepth());
    }

    /** @throws Exception */
    public function testSetMinDepth(): void
    {
        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        self::assertSame(0, $helper->getMinDepth());

        $helper->setMinDepth(4);

        self::assertSame(4, $helper->getMinDepth());

        $helper->setMinDepth(-1);

        self::assertSame(0, $helper->getMinDepth());

        $helper->setMinDepth(0);

        self::assertSame(0, $helper->getMinDepth());

        $helper->setMinDepth(1);

        self::assertSame(1, $helper->getMinDepth());

        $helper->setMinDepth(4);

        self::assertSame(4, $helper->getMinDepth());
    }

    /** @throws Exception */
    public function testSetRenderInvisible(): void
    {
        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        self::assertFalse($helper->getRenderInvisible());

        $helper->setRenderInvisible(renderInvisible: true);

        self::assertTrue($helper->getRenderInvisible());
    }

    /** @throws Exception */
    public function testSetRole(): void
    {
        $role        = 'testRole';
        $defaultRole = 'testDefaultRole';

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        self::assertSame([], $helper->getRoles());
        self::assertFalse($helper->hasRoles());

        Navigation::setDefaultRole($defaultRole);

        self::assertSame([$defaultRole], $helper->getRoles());
        self::assertTrue($helper->hasRoles());

        $helper->setRoles([$role]);

        self::assertSame([$role], $helper->getRoles());
        self::assertTrue($helper->hasRoles());
    }

    /** @throws Exception */
    public function testSetUseAuthorization(): void
    {
        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        self::assertFalse($helper->getUseAuthorization());

        $helper->setUseAuthorization();

        self::assertTrue($helper->getUseAuthorization());

        $helper->setUseAuthorization(useAuthorization: false);

        self::assertFalse($helper->getUseAuthorization());
    }

    /** @throws Exception */
    public function testSetAuthorization(): void
    {
        $auth = $this->createMock(AuthorizationInterface::class);
        $auth->expects(self::never())
            ->method('isGranted');

        $defaultAuth = $this->createMock(AuthorizationInterface::class);
        $defaultAuth->expects(self::never())
            ->method('isGranted');

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        self::assertNull($helper->getAuthorization());
        self::assertFalse($helper->hasAuthorization());

        assert($defaultAuth instanceof AuthorizationInterface);
        Navigation::setDefaultAuthorization($defaultAuth);

        self::assertSame($defaultAuth, $helper->getAuthorization());
        self::assertTrue($helper->hasAuthorization());

        assert($auth instanceof AuthorizationInterface);
        $helper->setAuthorization($auth);

        self::assertSame($auth, $helper->getAuthorization());
        self::assertTrue($helper->hasAuthorization());
    }

    /**
     * @throws Exception
     * @throws InvalidArgumentException
     */
    public function testSetContainer(): void
    {
        $container = self::createStub(ContainerInterface::class);

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $matcher         = self::exactly(2);
        $containerParser->expects($matcher)
            ->method('parseContainer')
            ->willReturnCallback(
                static function (ContainerInterface | null $containerParam) use ($matcher, $container): ContainerInterface | null {
                    $invocation = $matcher->numberOfInvocations();

                    match ($invocation) {
                        1 => self::assertNull($containerParam, (string) $invocation),
                        default => self::assertSame($container, $containerParam, (string) $invocation),
                    };

                    return match ($invocation) {
                        1 => null,
                        default => $container,
                    };
                },
            );

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $container1 = $helper->getContainer();

        self::assertInstanceOf(\Mimmi20\Mezzio\Navigation\Navigation::class, $container1);
        self::assertTrue($helper->hasContainer());

        $helper->setContainer();

        $container2 = $helper->getContainer();

        self::assertInstanceOf(\Mimmi20\Mezzio\Navigation\Navigation::class, $container2);
        self::assertNotSame($container1, $container2);
        self::assertTrue($helper->hasContainer());

        $helper->setContainer($container);

        self::assertSame($container, $helper->getContainer());
        self::assertTrue($helper->hasContainer());
    }

    /** @throws Exception */
    public function testSetInjectContainer(): void
    {
        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        self::assertTrue($helper->getInjectContainer());

        $helper->setInjectContainer(injectContainer: false);

        self::assertFalse($helper->getInjectContainer());

        $helper->setInjectContainer();

        self::assertTrue($helper->getInjectContainer());
    }

    /** @throws InvalidArgumentException */
    public function testSetContainerWithStringDefaultAndNavigationNotFound(): void
    {
        $name = 'default';

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::once())
            ->method('parseContainer')
            ->with($name)
            ->willThrowException(new InvalidArgumentException('test'));

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('test');
        $this->expectExceptionCode(0);

        $helper->setContainer($name);
    }

    /**
     * @throws Exception
     * @throws InvalidArgumentException
     */
    public function testSetContainerWithStringFound(): void
    {
        $container = self::createStub(ContainerInterface::class);
        $name      = 'Mimmi20\Mezzio\Navigation\Top';

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::once())
            ->method('parseContainer')
            ->with($name)
            ->willReturn($container);

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $helper->setContainer($name);

        self::assertSame($container, $helper->getContainer());
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testDoNotAccept(): void
    {
        $container = self::createStub(ContainerInterface::class);
        $name      = 'Mimmi20\Mezzio\Navigation\Top';

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::once())
            ->method('isVisible')
            ->with(false)
            ->willReturn(false);
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::never())
            ->method('isActive');
        $page->expects(self::never())
            ->method('getLabel');
        $page->expects(self::never())
            ->method('getTextDomain');
        $page->expects(self::never())
            ->method('getTitle');
        $page->expects(self::never())
            ->method('getId');
        $page->expects(self::never())
            ->method('getClass');
        $page->expects(self::never())
            ->method('getHref');
        $page->expects(self::never())
            ->method('getTarget');
        $page->expects(self::never())
            ->method('hasPage');
        $page->expects(self::never())
            ->method('hasPages');
        $page->expects(self::never())
            ->method('getLiClass');

        $auth = $this->createMock(AuthorizationInterface::class);
        $auth->expects(self::never())
            ->method('isGranted');

        $role = 'testRole';

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::once())
            ->method('parseContainer')
            ->with($name)
            ->willReturn($container);

        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $helper->setContainer($name);
        $helper->setRoles([$role]);

        assert($auth instanceof AuthorizationInterface);
        $helper->setAuthorization($auth);

        self::assertFalse($helper->accept($page));
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testFindHelperInjectsOncePerHelperAndContainer(): void
    {
        $role = 'test';

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $container1 = self::createStub(ContainerInterface::class);
        $container2 = self::createStub(ContainerInterface::class);

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::exactly(2))
            ->method('parseContainer')
            ->willReturnArgument(0);

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        // menu is injected twice: once for each container
        $menu = $this->createMock(ViewHelperInterface::class);
        $menu->expects(self::exactly(4))
            ->method('setContainer');
        $menu->expects(self::exactly(2))
            ->method('setUseAuthorization')
            ->with(false);
        $menu->expects(self::exactly(2))
            ->method('hasRoles')
            ->willReturn(true);
        $menu->expects(self::never())
            ->method('setRoles');

        // breadcrumbs shares the container with menu, but has to be injected on its own
        $breadcrumbs = $this->createMock(ViewHelperInterface::class);
        $breadcrumbs->expects(self::exactly(2))
            ->method('setContainer');
        $breadcrumbs->expects(self::once())
            ->method('setUseAuthorization')
            ->with(false);
        $breadcrumbs->expects(self::once())
            ->method('hasRoles')
            ->willReturn(false);
        $breadcrumbs->expects(self::once())
            ->method('setRoles')
            ->with([$role]);

        $pluginManager = $this->createPluginManager(
            services: [Menu::class => $menu, Breadcrumbs::class => $breadcrumbs],
        );
        $helper->setPluginManager($pluginManager);
        $helper->setRoles([$role]);

        $helper->setContainer($container1);

        self::assertSame($menu, $helper->findHelper('menu'));
        self::assertSame($breadcrumbs, $helper->findHelper('breadcrumbs'));

        $helper->setContainer($container2);

        self::assertSame($menu, $helper->findHelper('menu'));
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     * @throws \Mimmi20\Mezzio\Navigation\Exception\InvalidArgumentException
     */
    public function testFindActiveWithMaxDepthZero(): void
    {
        $child = new Uri();
        $child->setActive(active: true);

        $parent = new Uri();
        $parent->addPage($child);

        $container = new \Mimmi20\Mezzio\Navigation\Navigation();
        $container->addPage($parent);

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::exactly(2))
            ->method('parseContainer')
            ->with($container)
            ->willReturn($container);

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        self::assertSame(['page' => $parent, 'depth' => 0], $helper->findActive($container, 0, 0));
        self::assertSame(['page' => $child, 'depth' => 1], $helper->findActive($container, 0, -1));
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     * @throws \Mimmi20\Mezzio\Navigation\Exception\InvalidArgumentException
     */
    public function testFindActiveIgnoresParentOfInvisibleActivePage(): void
    {
        $child = new Uri();
        $child->setActive(active: true);
        $child->setVisible(visible: false);

        $parent = new Uri();
        $parent->addPage($child);

        $container = new \Mimmi20\Mezzio\Navigation\Navigation();
        $container->addPage($parent);

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::once())
            ->method('parseContainer')
            ->with($container)
            ->willReturn($container);

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        self::assertSame([], $helper->findActive($container));
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     */
    public function testAcceptStopsAtFirstGrantedRole(): void
    {
        $resource  = 'testResource';
        $privilege = 'testPrivilege';
        $role1     = 'testRole1';
        $role2     = 'testRole2';

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::once())
            ->method('isVisible')
            ->with(false)
            ->willReturn(true);
        $page->expects(self::once())
            ->method('getResource')
            ->willReturn($resource);
        $page->expects(self::once())
            ->method('getPrivilege')
            ->willReturn($privilege);
        $page->expects(self::once())
            ->method('getParent')
            ->willReturn(null);

        $auth = $this->createMock(AuthorizationInterface::class);
        $auth->expects(self::once())
            ->method('isGranted')
            ->with($role1, $resource, $privilege)
            ->willReturn(true);

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $helper->setUseAuthorization();
        $helper->setRoles([$role1, $role2]);

        assert($auth instanceof AuthorizationInterface);
        $helper->setAuthorization($auth);

        self::assertTrue($helper->accept($page));
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testHtmlify(): void
    {
        $expected = '<a idEscaped="testIdEscaped" titleEscaped="testTitleTranslatedAndEscaped" classEscaped="testClassEscaped" hrefEscaped="#Escaped">testLabelTranslatedAndEscaped</a>';

        $container = self::createStub(ContainerInterface::class);
        $name      = 'Mimmi20\Mezzio\Navigation\Top';

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::never())
            ->method('isVisible');
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::never())
            ->method('getLabel');
        $page->expects(self::never())
            ->method('getTitle');
        $page->expects(self::never())
            ->method('getTextDomain');
        $page->expects(self::never())
            ->method('getId');
        $page->expects(self::never())
            ->method('getClass');
        $page->expects(self::never())
            ->method('getHref');
        $page->expects(self::never())
            ->method('getTarget');

        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::once())
            ->method('toHtml')
            ->with(Navigation::class, $page)
            ->willReturn($expected);

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::once())
            ->method('parseContainer')
            ->with($name)
            ->willReturn($container);

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        $helper->setContainer($name);

        assert(
            $page instanceof PageInterface,
            sprintf(
                '$page should be an Instance of %s, but was %s',
                PageInterface::class,
                $page::class,
            ),
        );
        self::assertSame($expected, $helper->htmlify($page));
    }

    /** @throws Exception */
    public function testSetIndent(): void
    {
        $htmlify = $this->createMock(HtmlifyInterface::class);
        $htmlify->expects(self::never())
            ->method('toHtml');

        $containerParser = $this->createMock(ContainerParserInterface::class);
        $containerParser->expects(self::never())
            ->method('parseContainer');

        assert($htmlify instanceof HtmlifyInterface);
        assert($containerParser instanceof ContainerParserInterface);
        $helper = new Navigation(htmlify: $htmlify, containerParser: $containerParser);

        self::assertSame('', $helper->getIndent());

        $helper->setIndent(1);

        self::assertSame(' ', $helper->getIndent());

        $helper->setIndent('    ');

        self::assertSame('    ', $helper->getIndent());
    }

    /**
     * @param array<string, ViewHelperInterface>                     $services
     * @param array<string, callable(): (never|ViewHelperInterface)> $factories
     *
     * @throws void
     */
    private function createPluginManager(array $services = [], array $factories = []): PluginManager
    {
        return new PluginManager(
            new ServiceManager(),
            ['services' => $services, 'factories' => $factories],
        );
    }
}
