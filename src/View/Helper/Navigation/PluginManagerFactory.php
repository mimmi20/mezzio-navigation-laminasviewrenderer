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

use Laminas\ServiceManager\Factory\FactoryInterface;
use Laminas\ServiceManager\ServiceManager;
use Laminas\Stdlib\ArrayUtils;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

use function array_key_exists;
use function is_array;

/** @phpstan-import-type ServiceManagerConfiguration from ServiceManager */
final class PluginManagerFactory implements FactoryInterface
{
    /**
     * @param array<string, mixed>|null $options
     *
     * @throws ContainerExceptionInterface
     *
     * @phpcsSuppress SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
     */
    #[Override]
    public function __invoke(
        ContainerInterface $container,
        string $requestedName,
        array | null $options = null,
    ): PluginManager {
        $config = $this->getHelperConfig($container);

        if ($options !== null) {
            // ArrayUtils::merge() appends list entries (initializers, abstract factories,
            // delegator lists) instead of replacing them by index, while named entries
            // (aliases, services, factories, ...) from $options still take precedence.
            // phpcs:disable SlevomatCodingStandard.PHP.RequireExplicitAssertion.RequiredExplicitAssertion -- ServiceManagerConfiguration is a type alias, not a class
            /** @var ServiceManagerConfiguration $config */
            $config = ArrayUtils::merge($config, $options);
            // phpcs:enable SlevomatCodingStandard.PHP.RequireExplicitAssertion.RequiredExplicitAssertion
        }

        return new PluginManager($container, $config);
    }

    /**
     * Reads the navigation helper configuration from the application config
     *
     * @return ServiceManagerConfiguration
     *
     * @throws ContainerExceptionInterface
     */
    private function getHelperConfig(ContainerInterface $container): array
    {
        // If this is in a laminas-mvc application, the ServiceListener will inject
        // merged configuration during bootstrap.
        if ($container->has('ServiceListener') || !$container->has('config')) {
            return [];
        }

        $config = $container->get('config');

        if (
            !is_array($config)
            || !array_key_exists('navigation_helpers', $config)
            || !is_array($config['navigation_helpers'])
        ) {
            return [];
        }

        // phpcs:disable SlevomatCodingStandard.PHP.RequireExplicitAssertion.RequiredExplicitAssertion -- ServiceManagerConfiguration is a type alias, not a class
        /** @var ServiceManagerConfiguration $helperConfig */
        $helperConfig = $config['navigation_helpers'];
        // phpcs:enable SlevomatCodingStandard.PHP.RequireExplicitAssertion.RequiredExplicitAssertion

        return $helperConfig;
    }
}
