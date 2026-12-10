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

use AssertionError;
use Laminas\Escaper\EscaperInterface;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Laminas\ServiceManager\ServiceManager;
use Laminas\Translator\TranslatorInterface;
use Laminas\View\Helper\EscapeHtml;
use Laminas\View\HelperPluginManager as ViewHelperPluginManager;
use Laminas\View\HelperPluginManagerInterface;
use Laminas\View\Renderer\RendererInterface;
use Mezzio\LaminasView\LaminasViewRenderer;
use Mezzio\Template\Exception\InvalidArgumentException as TemplateInvalidArgumentException;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\ContainerParserInterface;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\HtmlifyInterface;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\AbstractBreadcrumbs;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Breadcrumbs;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\BreadcrumbsFactory;
use PHPUnit\Framework\Attributes\RequiresSetting;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use ReflectionProperty;

final class BreadcrumbsFactoryTest extends TestCase
{
    /**
     * @throws Exception
     * @throws ContainerExceptionInterface
     * @throws TemplateInvalidArgumentException
     */
    public function testInvocationWithTranslator(): void
    {
        $htmlify         = self::createStub(HtmlifyInterface::class);
        $containerParser = self::createStub(ContainerParserInterface::class);
        $translator      = self::createStub(TranslatorInterface::class);
        $escaper         = new EscapeHtml(self::createStub(EscaperInterface::class));
        $plugin          = new ViewHelperPluginManager(
            new ServiceManager(),
            ['services' => [EscapeHtml::class => $escaper]],
        );
        $renderer        = new LaminasViewRenderer(
            self::createStub(RendererInterface::class),
            self::createStub(HelperPluginManagerInterface::class),
            layout: null,
        );

        $container = $this->createMock(ServiceLocatorInterface::class);
        $container->expects(self::once())
            ->method('has')
            ->with(TranslatorInterface::class)
            ->willReturn(true);
        $matcher = self::exactly(5);
        $container->expects($matcher)
            ->method('get')
            ->willReturnCallback(
                static function (string $id) use ($matcher, $plugin, $translator, $htmlify, $containerParser, $renderer): mixed {
                    $invocation = $matcher->numberOfInvocations();

                    match ($invocation) {
                        1 => self::assertSame(
                            ViewHelperPluginManager::class,
                            $id,
                            (string) $invocation,
                        ),
                        2 => self::assertSame(TranslatorInterface::class, $id, (string) $invocation),
                        3 => self::assertSame(HtmlifyInterface::class, $id, (string) $invocation),
                        4 => self::assertSame(
                            ContainerParserInterface::class,
                            $id,
                            (string) $invocation,
                        ),
                        default => self::assertSame(
                            LaminasViewRenderer::class,
                            $id,
                            (string) $invocation,
                        ),
                    };

                    return match ($invocation) {
                        1 => $plugin,
                        2 => $translator,
                        3 => $htmlify,
                        4 => $containerParser,
                        default => $renderer,
                    };
                },
            );

        $helper = (new BreadcrumbsFactory())($container);

        self::assertInstanceOf(Breadcrumbs::class, $helper);
        self::assertSame(
            $escaper,
            (new ReflectionProperty(AbstractBreadcrumbs::class, 'escaper'))->getValue($helper),
        );
    }

    /**
     * @throws Exception
     * @throws ContainerExceptionInterface
     * @throws TemplateInvalidArgumentException
     */
    public function testInvocationWithoutTranslator(): void
    {
        $htmlify         = self::createStub(HtmlifyInterface::class);
        $containerParser = self::createStub(ContainerParserInterface::class);
        $escaper         = new EscapeHtml(self::createStub(EscaperInterface::class));
        $plugin          = new ViewHelperPluginManager(
            new ServiceManager(),
            ['services' => [EscapeHtml::class => $escaper]],
        );
        $renderer        = new LaminasViewRenderer(
            self::createStub(RendererInterface::class),
            self::createStub(HelperPluginManagerInterface::class),
            layout: null,
        );

        $container = $this->createMock(ServiceLocatorInterface::class);
        $container->expects(self::once())
            ->method('has')
            ->with(TranslatorInterface::class)
            ->willReturn(false);
        $matcher = self::exactly(4);
        $container->expects($matcher)
            ->method('get')
            ->willReturnCallback(
                static function (string $id) use ($matcher, $plugin, $htmlify, $containerParser, $renderer): mixed {
                    $invocation = $matcher->numberOfInvocations();

                    match ($invocation) {
                        1 => self::assertSame(
                            ViewHelperPluginManager::class,
                            $id,
                            (string) $invocation,
                        ),
                        2 => self::assertSame(HtmlifyInterface::class, $id, (string) $invocation),
                        3 => self::assertSame(
                            ContainerParserInterface::class,
                            $id,
                            (string) $invocation,
                        ),
                        default => self::assertSame(
                            LaminasViewRenderer::class,
                            $id,
                            (string) $invocation,
                        ),
                    };

                    return match ($invocation) {
                        1 => $plugin,
                        2 => $htmlify,
                        3 => $containerParser,
                        default => $renderer,
                    };
                },
            );

        $helper = (new BreadcrumbsFactory())($container);

        self::assertInstanceOf(Breadcrumbs::class, $helper);
        self::assertSame(
            $escaper,
            (new ReflectionProperty(AbstractBreadcrumbs::class, 'escaper'))->getValue($helper),
        );
    }

    /**
     * @throws Exception
     * @throws ContainerExceptionInterface
     */
    #[RequiresSetting(setting: 'zend.assertions', value: '1')]
    public function testInvocationWithAssertionError(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->expects(self::never())
            ->method('get');

        $this->expectException(AssertionError::class);
        $this->expectExceptionCode(1);
        $this->expectExceptionMessage('assert($container instanceof ServiceLocatorInterface)');

        (new BreadcrumbsFactory())($container);
    }
}
