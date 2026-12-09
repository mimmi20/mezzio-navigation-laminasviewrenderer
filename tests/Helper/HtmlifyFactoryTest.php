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

namespace Mimmi20Test\Mezzio\Navigation\LaminasView\Helper;

use Laminas\Escaper\EscaperInterface;
use Laminas\ServiceManager\ServiceManager;
use Laminas\Translator\TranslatorInterface;
use Laminas\View\Helper\EscapeHtml;
use Laminas\View\HelperPluginManager as ViewHelperPluginManager;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\HtmlElementInterface;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\Htmlify;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\HtmlifyFactory;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use ReflectionException;
use ReflectionProperty;

use function assert;

final class HtmlifyFactoryTest extends TestCase
{
    /**
     * @throws Exception
     * @throws ContainerExceptionInterface
     * @throws ReflectionException
     */
    public function testInvocationWithoutTranslator(): void
    {
        $escaper     = new EscapeHtml(self::createStub(EscaperInterface::class));
        $plugin      = new ViewHelperPluginManager(
            new ServiceManager(),
            ['services' => [EscapeHtml::class => $escaper]],
        );
        $htmlElement = self::createStub(HtmlElementInterface::class);

        $container = $this->createMock(ContainerInterface::class);
        $container->expects(self::once())
            ->method('has')
            ->with(TranslatorInterface::class)
            ->willReturn(false);
        $matcher = self::exactly(2);
        $container->expects($matcher)
            ->method('get')
            ->willReturnCallback(
                static function (string $id) use ($matcher, $plugin, $htmlElement): mixed {
                    match ($matcher->numberOfInvocations()) {
                        1 => self::assertSame(ViewHelperPluginManager::class, $id),
                        default => self::assertSame(HtmlElementInterface::class, $id),
                    };

                    return match ($matcher->numberOfInvocations()) {
                        1 => $plugin,
                        default => $htmlElement,
                    };
                },
            );

        assert($container instanceof ContainerInterface);
        $helper = (new HtmlifyFactory())($container, '');

        self::assertInstanceOf(Htmlify::class, $helper);
        self::assertSame($escaper, (new ReflectionProperty($helper, 'escaper'))->getValue($helper));
    }

    /**
     * @throws Exception
     * @throws ContainerExceptionInterface
     * @throws ReflectionException
     */
    public function testInvocationWithTranslator(): void
    {
        $escaper     = new EscapeHtml(self::createStub(EscaperInterface::class));
        $plugin      = new ViewHelperPluginManager(
            new ServiceManager(),
            ['services' => [EscapeHtml::class => $escaper]],
        );
        $htmlElement = self::createStub(HtmlElementInterface::class);
        $translator  = self::createStub(TranslatorInterface::class);

        $container = $this->createMock(ContainerInterface::class);
        $container->expects(self::once())
            ->method('has')
            ->with(TranslatorInterface::class)
            ->willReturn(true);
        $matcher = self::exactly(3);
        $container->expects($matcher)
            ->method('get')
            ->willReturnCallback(
                static function (string $id) use ($matcher, $translator, $plugin, $htmlElement): mixed {
                    match ($matcher->numberOfInvocations()) {
                        1 => self::assertSame(TranslatorInterface::class, $id),
                        2 => self::assertSame(ViewHelperPluginManager::class, $id),
                        default => self::assertSame(HtmlElementInterface::class, $id),
                    };

                    return match ($matcher->numberOfInvocations()) {
                        1 => $translator,
                        2 => $plugin,
                        default => $htmlElement,
                    };
                },
            );

        assert($container instanceof ContainerInterface);
        $helper = (new HtmlifyFactory())($container, '');

        self::assertInstanceOf(Htmlify::class, $helper);
        self::assertSame($escaper, (new ReflectionProperty($helper, 'escaper'))->getValue($helper));
    }
}
