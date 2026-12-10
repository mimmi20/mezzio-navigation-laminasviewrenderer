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

namespace Mimmi20Test\Mezzio\Navigation\LaminasView\View\Helper\Navigation;

use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Navigation\PluginManager;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Navigation\PluginManagerFactory;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\ViewHelperInterface;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

use function assert;

final class PluginManagerFactoryTest extends TestCase
{
    /**
     * @throws Exception
     * @throws ContainerExceptionInterface
     */
    public function testInvocationHasServiceListener(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->expects(self::once())
            ->method('has')
            ->with('ServiceListener')
            ->willReturn(true);
        $container->expects(self::never())
            ->method('get');

        assert($container instanceof ContainerInterface);
        $result = (new PluginManagerFactory())($container, '');

        self::assertInstanceOf(PluginManager::class, $result);
    }

    /**
     * @throws Exception
     * @throws ContainerExceptionInterface
     */
    public function testInvocationHasNoServiceListenerAndNoConfig(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        $matcher   = self::exactly(2);
        $container->expects($matcher)
            ->method('has')
            ->willReturnCallback(
                static function (string $id) use ($matcher): bool {
                    $invocation = $matcher->numberOfInvocations();

                    match ($invocation) {
                        1 => self::assertSame('ServiceListener', $id, (string) $invocation),
                        default => self::assertSame('config', $id, (string) $invocation),
                    };

                    return false;
                },
            );
        $container->expects(self::never())
            ->method('get');

        assert($container instanceof ContainerInterface);
        $result = (new PluginManagerFactory())($container, '');

        self::assertInstanceOf(PluginManager::class, $result);
    }

    /**
     * @throws Exception
     * @throws ContainerExceptionInterface
     */
    public function testInvocationHasNoServiceListenerButAnEmptyConfig(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        $matcher   = self::exactly(2);
        $container->expects($matcher)
            ->method('has')
            ->willReturnCallback(
                static function (string $id) use ($matcher): bool {
                    $invocation = $matcher->numberOfInvocations();

                    match ($invocation) {
                        1 => self::assertSame('ServiceListener', $id, (string) $invocation),
                        default => self::assertSame('config', $id, (string) $invocation),
                    };

                    return match ($invocation) {
                        1 => false,
                        default => true,
                    };
                },
            );
        $container->expects(self::once())
            ->method('get')
            ->with('config')
            ->willReturn([]);

        assert($container instanceof ContainerInterface);
        $result = (new PluginManagerFactory())($container, '');

        self::assertInstanceOf(PluginManager::class, $result);
    }

    /**
     * @throws Exception
     * @throws ContainerExceptionInterface
     */
    public function testInvocationHasNoServiceListenerButAConfig(): void
    {
        $menu = self::createStub(ViewHelperInterface::class);

        $container = $this->createMock(ContainerInterface::class);
        $matcher   = self::exactly(2);
        $container->expects($matcher)
            ->method('has')
            ->willReturnCallback(
                static function (string $id) use ($matcher): bool {
                    $invocation = $matcher->numberOfInvocations();

                    match ($invocation) {
                        1 => self::assertSame('ServiceListener', $id, (string) $invocation),
                        default => self::assertSame('config', $id, (string) $invocation),
                    };

                    return match ($invocation) {
                        1 => false,
                        default => true,
                    };
                },
            );
        $container->expects(self::once())
            ->method('get')
            ->with('config')
            ->willReturn(
                [
                    'navigation_helpers' => [
                        'aliases' => ['custom' => 'customMenu'],
                        'services' => ['customMenu' => $menu],
                    ],
                ],
            );

        assert($container instanceof ContainerInterface);
        $result = (new PluginManagerFactory())($container, '');

        self::assertInstanceOf(PluginManager::class, $result);
        self::assertSame($menu, $result->get('custom'));
        self::assertTrue($result->has('menu'));
    }

    /**
     * @throws Exception
     * @throws ContainerExceptionInterface
     */
    public function testInvocationMergesOptionsIntoConfig(): void
    {
        $menu  = self::createStub(ViewHelperInterface::class);
        $links = self::createStub(ViewHelperInterface::class);

        $container = $this->createMock(ContainerInterface::class);
        $matcher   = self::exactly(2);
        $container->expects($matcher)
            ->method('has')
            ->willReturnCallback(
                static function (string $id) use ($matcher): bool {
                    $invocation = $matcher->numberOfInvocations();

                    match ($invocation) {
                        1 => self::assertSame('ServiceListener', $id, (string) $invocation),
                        default => self::assertSame('config', $id, (string) $invocation),
                    };

                    return match ($invocation) {
                        1 => false,
                        default => true,
                    };
                },
            );
        $container->expects(self::once())
            ->method('get')
            ->with('config')
            ->willReturn(
                [
                    'navigation_helpers' => [
                        'aliases' => ['custom' => 'customMenu'],
                        'services' => ['customMenu' => $menu],
                    ],
                ],
            );

        assert($container instanceof ContainerInterface);
        $result = (new PluginManagerFactory())(
            $container,
            '',
            [
                'aliases' => ['other' => 'customLinks'],
                'services' => ['customLinks' => $links],
            ],
        );

        self::assertInstanceOf(PluginManager::class, $result);
        self::assertSame($menu, $result->get('custom'));
        self::assertSame($links, $result->get('other'));
        self::assertTrue($result->has('menu'));
    }

    /**
     * @throws Exception
     * @throws ContainerExceptionInterface
     */
    public function testInvocationKeepsInitializersAndDelegatorsFromConfigAndOptions(): void
    {
        $helper = self::createStub(ViewHelperInterface::class);
        $calls  = [];

        $container = $this->createMock(ContainerInterface::class);
        $matcher   = self::exactly(2);
        $container->expects($matcher)
            ->method('has')
            ->willReturnCallback(
                static function (string $id) use ($matcher): bool {
                    $invocation = $matcher->numberOfInvocations();

                    match ($invocation) {
                        1 => self::assertSame('ServiceListener', $id, (string) $invocation),
                        default => self::assertSame('config', $id, (string) $invocation),
                    };

                    return match ($invocation) {
                        1 => false,
                        default => true,
                    };
                },
            );
        $container->expects(self::once())
            ->method('get')
            ->with('config')
            ->willReturn(
                [
                    'navigation_helpers' => [
                        'factories' => ['custom' => static fn (): ViewHelperInterface => $helper],
                        'initializers' => [
                            static function () use (&$calls): void {
                                $calls[] = 'initializer-config';
                            },
                        ],
                        'delegators' => [
                            'custom' => [
                                static function (ContainerInterface $c, string $name, callable $callback) use ($container, &$calls): mixed {
                                    $calls[] = 'delegator-config';
                                    self::assertSame($container, $c);
                                    self::assertSame('custom', $name);

                                    return $callback();
                                },
                            ],
                        ],
                    ],
                ],
            );

        assert($container instanceof ContainerInterface);
        $result = (new PluginManagerFactory())(
            $container,
            '',
            [
                'initializers' => [
                    static function () use (&$calls): void {
                        $calls[] = 'initializer-options';
                    },
                ],
                'delegators' => [
                    'custom' => [
                        static function (ContainerInterface $c, string $name, callable $callback) use ($container, &$calls): mixed {
                            $calls[] = 'delegator-options';
                            self::assertSame($container, $c);
                            self::assertSame('custom', $name);

                            return $callback();
                        },
                    ],
                ],
            ],
        );

        self::assertSame($helper, $result->get('custom'));
        self::assertContains('initializer-config', $calls);
        self::assertContains('initializer-options', $calls);
        self::assertContains('delegator-config', $calls);
        self::assertContains('delegator-options', $calls);
        self::assertCount(4, $calls);
    }
}
