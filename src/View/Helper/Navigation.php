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

namespace Mimmi20\Mezzio\Navigation\LaminasView\View\Helper;

use Laminas\ServiceManager\Exception\InvalidServiceException;
use Laminas\ServiceManager\Exception\ServiceNotFoundException;
use Laminas\Stdlib\Exception\DomainException;
use Laminas\Stdlib\Exception\InvalidArgumentException;
use Laminas\View\Exception;
use Mimmi20\Mezzio\Navigation\ContainerInterface;
use Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Navigation\PluginManager;
use Mimmi20\Mezzio\Navigation\Page\PageInterface;
use Override;

use function assert;
use function spl_object_hash;
use function sprintf;

/**
 * Proxy helper for retrieving navigational helpers and forwarding calls
 *
 * @method Breadcrumbs breadcrumbs(ContainerInterface<PageInterface>|string|null $container = null)
 * @method Links       links(ContainerInterface<PageInterface>|string|null $container = null)
 * @method Menu        menu(ContainerInterface<PageInterface>|string|null $container = null)
 * @method Sitemap     sitemap(ContainerInterface<PageInterface>|string|null $container = null)
 */
final class Navigation extends AbstractHelper implements ViewHelperInterface
{
    /**
     * Default proxy to use in {@link render()}
     */
    private string $defaultProxy = 'menu';

    /**
     * Indicates whether a given helper has been injected
     *
     * @var array<string, bool>
     */
    private array $injected = [];

    /**
     * Whether Authorization should be injected when proxying
     */
    private bool $injectAuthorization           = true;
    private PluginManager | null $pluginManager = null;

    /**
     * Magic overload: Proxy to other navigation helpers or the container
     *
     * Examples of usage from a view script or layout:
     * <code>
     * // proxy to Menu helper and render container:
     * echo $this->navigation()->menu();
     *
     * // proxy to Breadcrumbs helper and set indentation:
     * $this->navigation()->breadcrumbs()->setIndent(8);
     *
     * // proxy to container and find all pages with 'blog' route:
     * $blogPages = $this->navigation()->findAllByRoute('blog');
     * </code>
     *
     * @param string                                                           $method    helper name or method name in container
     * @param array<int|string, ContainerInterface<PageInterface>|string|null> $arguments [optional] arguments to pass
     *
     * @return mixed returns what the proxied call returns
     *
     * @throws Exception\InvalidArgumentException
     * @throws Exception\RuntimeException
     */
    #[Override]
    public function __call(string $method, array $arguments = []): mixed
    {
        // check if call should proxy to another helper
        $helper = $this->findHelperStrict($method);

        return $helper(...$arguments);
    }

    /**
     * Renders helper
     *
     * @param ContainerInterface<PageInterface>|string|null $container
     *
     * @throws Exception\InvalidArgumentException
     * @throws Exception\RuntimeException
     */
    #[Override]
    public function render(ContainerInterface | string | null $container = null): string
    {
        $helper = $this->findHelperStrict($this->getDefaultProxy());

        try {
            return $helper->render($container);
        } catch (InvalidArgumentException | DomainException $e) {
            throw new Exception\RuntimeException($e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Returns the helper matching $proxy
     *
     * The helper must implement the interface
     * {@link \Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\Navigation}.
     *
     * @param string $proxy  helper name
     * @param bool   $strict [optional] whether an exception should be thrown if no helper is registered for $proxy. Default is true.
     *
     * @return ViewHelperInterface|null helper instance, or null if $strict is false and no plugin manager is set or no helper is registered for $proxy
     *
     * @throws Exception\RuntimeException if $strict is true and the helper cannot be found, or if a registered helper cannot be loaded (regardless of $strict)
     *
     * @api
     */
    public function findHelper(string $proxy, bool $strict = true): ViewHelperInterface | null
    {
        if ($strict) {
            return $this->findHelperStrict($proxy);
        }

        return $this->findHelperNonStrict($proxy);
    }

    /**
     * Sets the default proxy to use in {@link render()}
     *
     * @param string $proxy default proxy
     *
     * @throws void
     *
     * @api
     */
    public function setDefaultProxy(string $proxy): void
    {
        $this->defaultProxy = $proxy;
    }

    /**
     * Returns the default proxy to use in {@link render()}
     *
     * @throws void
     *
     * @api
     */
    public function getDefaultProxy(): string
    {
        return $this->defaultProxy;
    }

    /**
     * Sets whether Authorization should be injected when proxying
     *
     * @throws void
     *
     * @api
     */
    public function setInjectAuthorization(bool $injectAuthorization = true): void
    {
        $this->injectAuthorization = $injectAuthorization;
    }

    /**
     * Returns whether Authorization should be injected when proxying
     *
     * @throws void
     */
    public function getInjectAuthorization(): bool
    {
        return $this->injectAuthorization;
    }

    /**
     * Set manager for retrieving navigation helpers
     *
     * @throws void
     */
    public function setPluginManager(PluginManager $pluginManager): void
    {
        $this->pluginManager = $pluginManager;
    }

    /**
     * @throws void
     *
     * @api
     */
    public function getPluginManager(): PluginManager | null
    {
        return $this->pluginManager;
    }

    /**
     * Returns the helper matching $proxy
     *
     * The helper must implement the interface
     * {@link \Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\ViewHelperInterface}.
     *
     * @param string $proxy helper name
     *
     * @return ViewHelperInterface|null helper instance, or null if no plugin manager is set or no helper is registered for $proxy
     *
     * @throws Exception\RuntimeException if a registered helper cannot be loaded
     */
    private function findHelperNonStrict(string $proxy): ViewHelperInterface | null
    {
        if (!$this->pluginManager instanceof PluginManager) {
            return null;
        }

        if (!$this->pluginManager->has($proxy)) {
            return null;
        }

        try {
            $helper = $this->pluginManager->get($proxy);
        } catch (ServiceNotFoundException | InvalidServiceException $e) {
            throw new Exception\RuntimeException(
                sprintf('Failed to load plugin for %s', $proxy),
                0,
                $e,
            );
        }

        assert($helper instanceof ViewHelperInterface);

        $this->prepareHelper($helper);

        return $helper;
    }

    /**
     * Returns the helper matching $proxy
     *
     * The helper must implement the interface
     * {@link \Mimmi20\Mezzio\Navigation\LaminasView\View\Helper\ViewHelperInterface}.
     *
     * @param string $proxy helper name
     *
     * @return ViewHelperInterface helper instance
     *
     * @throws Exception\RuntimeException if helper cannot be found
     */
    private function findHelperStrict(string $proxy): ViewHelperInterface
    {
        if (!$this->pluginManager instanceof PluginManager) {
            throw new Exception\RuntimeException(
                sprintf('Failed to find plugin for %s, no PluginManager set', $proxy),
            );
        }

        if (!$this->pluginManager->has($proxy)) {
            throw new Exception\RuntimeException(
                sprintf('Failed to find plugin for %s', $proxy),
            );
        }

        try {
            $helper = $this->pluginManager->get($proxy);
        } catch (ServiceNotFoundException | InvalidServiceException $e) {
            throw new Exception\RuntimeException(
                sprintf('Failed to load plugin for %s', $proxy),
                0,
                $e,
            );
        }

        assert($helper instanceof ViewHelperInterface);

        $this->prepareHelper($helper);

        return $helper;
    }

    /** @throws void */
    private function prepareHelper(ViewHelperInterface $helper): void
    {
        $container = $this->getContainer();
        $hash      = spl_object_hash($container) . spl_object_hash($helper);

        if (!isset($this->injected[$hash])) {
            $helper->setContainer();

            $this->inject($helper);

            $this->injected[$hash] = true;
        } elseif ($this->getInjectContainer()) {
            $helper->setContainer($container);
        }
    }

    /**
     * Injects container, and Authorization to the given $helper if this
     * helper is configured to do so
     *
     * @param ViewHelperInterface $helper helper instance
     *
     * @throws void
     */
    private function inject(ViewHelperInterface $helper): void
    {
        if ($this->getInjectContainer() && !$helper->hasContainer()) {
            $helper->setContainer($this->getContainer());
        }

        if ($this->getInjectAuthorization() && !$helper->hasAuthorization()) {
            $helper->setAuthorization($this->getAuthorization());
        }

        $helper->setUseAuthorization($this->getUseAuthorization());

        $roles = $this->getRoles();

        if ($helper->hasRoles() || $roles === []) {
            return;
        }

        $helper->setRoles($roles);
    }
}
