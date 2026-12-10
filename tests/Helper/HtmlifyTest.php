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

use ArrayObject;
use Laminas\Escaper\EscaperInterface;
use Laminas\I18n\Exception\RuntimeException;
use Laminas\Translator\TranslatorInterface;
use Laminas\View\Exception\InvalidArgumentException;
use Laminas\View\Helper\EscapeHtml;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\HtmlElementInterface;
use Mimmi20\Mezzio\Navigation\LaminasView\Helper\Htmlify;
use Mimmi20\Mezzio\Navigation\Page\PageInterface;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\TestCase;

use function assert;

final class HtmlifyTest extends TestCase
{
    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testHtmlify(): void
    {
        $expected = '<a id="breadcrumbs-testIdEscaped" titleEscaped="testTitleTranslatedAndEscaped" classEscaped="testClassEscaped" hrefEscaped="#Escaped" targetEscaped="_blankEscaped">testLabelTranslatedAndEscaped</a>';

        $label                  = 'testLabel';
        $translatedLabel        = 'testLabelTranslated';
        $escapedTranslatedLabel = 'testLabelTranslatedAndEscaped';
        $title                  = 'testTitle';
        $tranalatedTitle        = 'testTitleTranslated';
        $textDomain             = 'testDomain';
        $id                     = 'testId';
        $class                  = 'test-class';
        $href                   = '#';
        $target                 = '_blank';

        $translatePlugin = $this->createMock(TranslatorInterface::class);
        $matcher         = self::exactly(2);
        $translatePlugin->expects($matcher)
            ->method('translate')
            ->willReturnCallback(
                static function (string $message, string | null $textDomainInput = null, string | null $locale = null) use ($matcher, $label, $title, $textDomain, $translatedLabel, $tranalatedTitle): string {
                    match ($matcher->numberOfInvocations()) {
                        1 => self::assertSame($label, $message),
                        default => self::assertSame($title, $message),
                    };

                    self::assertSame($textDomain, $textDomainInput);
                    self::assertNull($locale);

                    return match ($matcher->numberOfInvocations()) {
                        1 => $translatedLabel,
                        default => $tranalatedTitle,
                    };
                },
            );

        $escapeHtml = $this->createMock(EscaperInterface::class);
        $escapeHtml->expects(self::once())
            ->method('escapeHtml')
            ->with($translatedLabel)
            ->willReturn($escapedTranslatedLabel);

        $htmlElement = $this->createMock(HtmlElementInterface::class);
        $htmlElement->expects(self::once())
            ->method('toHtml')
            ->with(
                'a',
                ['id' => 'breadcrumbs-' . $id, 'title' => $tranalatedTitle, 'class' => $class, 'href' => $href, 'target' => $target],
                $escapedTranslatedLabel,
            )
            ->willReturn($expected);

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::never())
            ->method('isVisible');
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::once())
            ->method('getLabel')
            ->willReturn($label);
        $page->expects(self::once())
            ->method('getTitle')
            ->willReturn($title);
        $page->expects(self::once())
            ->method('getTextDomain')
            ->willReturn($textDomain);
        $page->expects(self::once())
            ->method('getId')
            ->willReturn($id);
        $page->expects(self::once())
            ->method('getClass')
            ->willReturn($class);
        $page->expects(self::exactly(2))
            ->method('getHref')
            ->willReturn($href);
        $page->expects(self::once())
            ->method('getTarget')
            ->willReturn($target);
        $page->expects(self::once())
            ->method('getCustomProperties')
            ->willReturn([]);
        $page->expects(self::never())
            ->method('hashCode');
        $page->expects(self::never())
            ->method('getOrder');
        $page->expects(self::never())
            ->method('setParent');

        assert($escapeHtml instanceof EscaperInterface);
        assert($htmlElement instanceof HtmlElementInterface);
        assert($translatePlugin instanceof TranslatorInterface);
        $helper = new Htmlify(new EscapeHtml($escapeHtml), $htmlElement, $translatePlugin);

        assert($page instanceof PageInterface);
        self::assertSame($expected, $helper->toHtml('Breadcrumbs', $page));
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testHtmlifyTranslatesWithDefaultTextDomainIfPageHasNone(): void
    {
        $expected = '<a id="breadcrumbs-testIdEscaped" titleEscaped="testTitleTranslatedAndEscaped" classEscaped="testClassEscaped" hrefEscaped="#Escaped" targetEscaped="_blankEscaped">testLabelTranslatedAndEscaped</a>';

        $label                  = 'testLabel';
        $translatedLabel        = 'testLabelTranslated';
        $escapedTranslatedLabel = 'testLabelTranslatedAndEscaped';
        $title                  = 'testTitle';
        $tranalatedTitle        = 'testTitleTranslated';
        $id                     = 'testId';
        $class                  = 'test-class';
        $href                   = '#';
        $target                 = '_blank';

        $translatePlugin = $this->createMock(TranslatorInterface::class);
        $matcher         = self::exactly(2);
        $translatePlugin->expects($matcher)
            ->method('translate')
            ->willReturnCallback(
                static function (string $message, string | null $textDomainInput = null, string | null $locale = null) use ($matcher, $label, $title, $translatedLabel, $tranalatedTitle): string {
                    match ($matcher->numberOfInvocations()) {
                        1 => self::assertSame($label, $message),
                        default => self::assertSame($title, $message),
                    };

                    self::assertSame(TranslatorInterface::DEFAULT_TEXT_DOMAIN, $textDomainInput);
                    self::assertNull($locale);

                    return match ($matcher->numberOfInvocations()) {
                        1 => $translatedLabel,
                        default => $tranalatedTitle,
                    };
                },
            );

        $escapeHtml = $this->createMock(EscaperInterface::class);
        $escapeHtml->expects(self::once())
            ->method('escapeHtml')
            ->with($translatedLabel)
            ->willReturn($escapedTranslatedLabel);

        $htmlElement = $this->createMock(HtmlElementInterface::class);
        $htmlElement->expects(self::once())
            ->method('toHtml')
            ->with(
                'a',
                ['id' => 'breadcrumbs-' . $id, 'title' => $tranalatedTitle, 'class' => $class, 'href' => $href, 'target' => $target],
                $escapedTranslatedLabel,
            )
            ->willReturn($expected);

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::never())
            ->method('isVisible');
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::once())
            ->method('getLabel')
            ->willReturn($label);
        $page->expects(self::once())
            ->method('getTitle')
            ->willReturn($title);
        $page->expects(self::once())
            ->method('getTextDomain')
            ->willReturn(null);
        $page->expects(self::once())
            ->method('getId')
            ->willReturn($id);
        $page->expects(self::once())
            ->method('getClass')
            ->willReturn($class);
        $page->expects(self::exactly(2))
            ->method('getHref')
            ->willReturn($href);
        $page->expects(self::once())
            ->method('getTarget')
            ->willReturn($target);
        $page->expects(self::once())
            ->method('getCustomProperties')
            ->willReturn([]);
        $page->expects(self::never())
            ->method('hashCode');
        $page->expects(self::never())
            ->method('getOrder');
        $page->expects(self::never())
            ->method('setParent');

        assert($escapeHtml instanceof EscaperInterface);
        assert($htmlElement instanceof HtmlElementInterface);
        assert($translatePlugin instanceof TranslatorInterface);
        $helper = new Htmlify(new EscapeHtml($escapeHtml), $htmlElement, $translatePlugin);

        assert($page instanceof PageInterface);
        self::assertSame($expected, $helper->toHtml('Breadcrumbs', $page));
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testHtmlifyWithoutTranslator(): void
    {
        $expected = '<a id="breadcrumbs-testIdEscaped" titleEscaped="testTitleTranslatedAndEscaped" classEscaped="testClassEscaped" hrefEscaped="#Escaped">testLabelEscaped</a>';

        $label        = 'testLabel';
        $escapedLabel = 'testLabelEscaped';
        $title        = 'testTitle';
        $id           = 'testId';
        $class        = 'test-class';
        $href         = '#';
        $target       = null;

        $escapeHtml = $this->createMock(EscaperInterface::class);
        $escapeHtml->expects(self::once())
            ->method('escapeHtml')
            ->with($label)
            ->willReturn($escapedLabel);

        $htmlElement = $this->createMock(HtmlElementInterface::class);
        $htmlElement->expects(self::once())
            ->method('toHtml')
            ->with(
                'a',
                ['id' => 'breadcrumbs-' . $id, 'title' => $title, 'class' => $class, 'href' => $href],
                $escapedLabel,
            )
            ->willReturn($expected);

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::never())
            ->method('isVisible');
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::once())
            ->method('getLabel')
            ->willReturn($label);
        $page->expects(self::once())
            ->method('getTitle')
            ->willReturn($title);
        $page->expects(self::never())
            ->method('getTextDomain');
        $page->expects(self::once())
            ->method('getId')
            ->willReturn($id);
        $page->expects(self::once())
            ->method('getClass')
            ->willReturn($class);
        $page->expects(self::exactly(2))
            ->method('getHref')
            ->willReturn($href);
        $page->expects(self::once())
            ->method('getTarget')
            ->willReturn($target);
        $page->expects(self::once())
            ->method('getCustomProperties')
            ->willReturn([]);
        $page->expects(self::never())
            ->method('hashCode');
        $page->expects(self::never())
            ->method('getOrder');
        $page->expects(self::never())
            ->method('setParent');

        assert($escapeHtml instanceof EscaperInterface);
        assert($htmlElement instanceof HtmlElementInterface);
        $helper = new Htmlify(new EscapeHtml($escapeHtml), $htmlElement);

        assert($page instanceof PageInterface);
        self::assertSame($expected, $helper->toHtml('Breadcrumbs', $page));
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testHtmlifyWithoutEscapingLabel(): void
    {
        $expected = '<a id="breadcrumbs-testIdEscaped" titleEscaped="testTitleTranslatedAndEscaped" classEscaped="testClassEscaped" hrefEscaped="#Escaped" targetEscaped="_blankEscaped">testLabelTranslated</a>';

        $label           = 'testLabel';
        $translatedLabel = 'testLabelTranslated';
        $title           = 'testTitle';
        $tranalatedTitle = 'testTitleTranslated';
        $textDomain      = 'testDomain';
        $id              = 'testId';
        $class           = 'test-class';
        $href            = '#';
        $target          = '_blank';

        $translatePlugin = $this->createMock(TranslatorInterface::class);
        $matcher         = self::exactly(2);
        $translatePlugin->expects($matcher)
            ->method('translate')
            ->willReturnCallback(
                static function (string $message, string | null $textDomainInput = null, string | null $locale = null) use ($matcher, $label, $title, $textDomain, $translatedLabel, $tranalatedTitle): string {
                    match ($matcher->numberOfInvocations()) {
                        1 => self::assertSame($label, $message),
                        default => self::assertSame($title, $message),
                    };

                    self::assertSame($textDomain, $textDomainInput);
                    self::assertNull($locale);

                    return match ($matcher->numberOfInvocations()) {
                        1 => $translatedLabel,
                        default => $tranalatedTitle,
                    };
                },
            );

        $escapeHtml = $this->createMock(EscaperInterface::class);
        $escapeHtml->expects(self::never())
            ->method('escapeHtml');

        $htmlElement = $this->createMock(HtmlElementInterface::class);
        $htmlElement->expects(self::once())
            ->method('toHtml')
            ->with(
                'a',
                ['id' => 'breadcrumbs-' . $id, 'title' => $tranalatedTitle, 'class' => $class, 'href' => $href, 'target' => $target],
                $translatedLabel,
            )
            ->willReturn($expected);

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::never())
            ->method('isVisible');
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::once())
            ->method('getLabel')
            ->willReturn($label);
        $page->expects(self::once())
            ->method('getTitle')
            ->willReturn($title);
        $page->expects(self::once())
            ->method('getTextDomain')
            ->willReturn($textDomain);
        $page->expects(self::once())
            ->method('getId')
            ->willReturn($id);
        $page->expects(self::once())
            ->method('getClass')
            ->willReturn($class);
        $page->expects(self::exactly(2))
            ->method('getHref')
            ->willReturn($href);
        $page->expects(self::once())
            ->method('getTarget')
            ->willReturn($target);
        $page->expects(self::once())
            ->method('getCustomProperties')
            ->willReturn([]);
        $page->expects(self::never())
            ->method('hashCode');
        $page->expects(self::never())
            ->method('getOrder');
        $page->expects(self::never())
            ->method('setParent');

        assert($escapeHtml instanceof EscaperInterface);
        assert($htmlElement instanceof HtmlElementInterface);
        assert($translatePlugin instanceof TranslatorInterface);
        $helper = new Htmlify(new EscapeHtml($escapeHtml), $htmlElement, $translatePlugin);

        assert($page instanceof PageInterface);
        self::assertSame($expected, $helper->toHtml('Breadcrumbs', $page, escapeLabel: false));
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testHtmlifyWithoutTranslatorAndEscapingLabel(): void
    {
        $expected = '<a id="breadcrumbs-testIdEscaped" titleEscaped="testTitleTranslatedAndEscaped" classEscaped="testClassEscaped" hrefEscaped="#Escaped">testLabel</a>';

        $label  = 'testLabel';
        $title  = 'testTitle';
        $id     = 'testId';
        $class  = 'test-class';
        $href   = '#';
        $target = null;

        $escapeHtml = $this->createMock(EscaperInterface::class);
        $escapeHtml->expects(self::never())
            ->method('escapeHtml');

        $htmlElement = $this->createMock(HtmlElementInterface::class);
        $htmlElement->expects(self::once())
            ->method('toHtml')
            ->with(
                'a',
                ['id' => 'breadcrumbs-' . $id, 'title' => $title, 'class' => $class, 'href' => $href],
                $label,
            )
            ->willReturn($expected);

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::never())
            ->method('isVisible');
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::once())
            ->method('getLabel')
            ->willReturn($label);
        $page->expects(self::once())
            ->method('getTitle')
            ->willReturn($title);
        $page->expects(self::never())
            ->method('getTextDomain');
        $page->expects(self::once())
            ->method('getId')
            ->willReturn($id);
        $page->expects(self::once())
            ->method('getClass')
            ->willReturn($class);
        $page->expects(self::exactly(2))
            ->method('getHref')
            ->willReturn($href);
        $page->expects(self::once())
            ->method('getTarget')
            ->willReturn($target);
        $page->expects(self::once())
            ->method('getCustomProperties')
            ->willReturn([]);
        $page->expects(self::never())
            ->method('hashCode');
        $page->expects(self::never())
            ->method('getOrder');
        $page->expects(self::never())
            ->method('setParent');

        assert($escapeHtml instanceof EscaperInterface);
        assert($htmlElement instanceof HtmlElementInterface);
        $helper = new Htmlify(new EscapeHtml($escapeHtml), $htmlElement);

        assert($page instanceof PageInterface);
        self::assertSame($expected, $helper->toHtml('Breadcrumbs', $page, escapeLabel: false));
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testHtmlifyWithClassOnListItem(): void
    {
        $expected = '<a id="breadcrumbs-testIdEscaped" titleEscaped="testTitleTranslatedAndEscaped" hrefEscaped="#Escaped" targetEscaped="_blankEscaped">testLabelTranslatedAndEscaped</a>';

        $label                  = 'testLabel';
        $translatedLabel        = 'testLabelTranslated';
        $escapedTranslatedLabel = 'testLabelTranslatedAndEscaped';
        $title                  = 'testTitle';
        $tranalatedTitle        = 'testTitleTranslated';
        $textDomain             = 'testDomain';
        $id                     = 'testId';
        $href                   = '#';
        $target                 = '_blank';

        $translatePlugin = $this->createMock(TranslatorInterface::class);
        $matcher         = self::exactly(2);
        $translatePlugin->expects($matcher)
            ->method('translate')
            ->willReturnCallback(
                static function (string $message, string | null $textDomainInput = null, string | null $locale = null) use ($matcher, $label, $title, $textDomain, $translatedLabel, $tranalatedTitle): string {
                    match ($matcher->numberOfInvocations()) {
                        1 => self::assertSame($label, $message),
                        default => self::assertSame($title, $message),
                    };

                    self::assertSame($textDomain, $textDomainInput);
                    self::assertNull($locale);

                    return match ($matcher->numberOfInvocations()) {
                        1 => $translatedLabel,
                        default => $tranalatedTitle,
                    };
                },
            );

        $escapeHtml = $this->createMock(EscaperInterface::class);
        $escapeHtml->expects(self::once())
            ->method('escapeHtml')
            ->with($translatedLabel)
            ->willReturn($escapedTranslatedLabel);

        $htmlElement = $this->createMock(HtmlElementInterface::class);
        $htmlElement->expects(self::once())
            ->method('toHtml')
            ->with(
                'a',
                ['id' => 'breadcrumbs-' . $id, 'title' => $tranalatedTitle, 'href' => $href, 'target' => $target],
                $escapedTranslatedLabel,
            )
            ->willReturn($expected);

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::never())
            ->method('isVisible');
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::once())
            ->method('getLabel')
            ->willReturn($label);
        $page->expects(self::once())
            ->method('getTitle')
            ->willReturn($title);
        $page->expects(self::once())
            ->method('getTextDomain')
            ->willReturn($textDomain);
        $page->expects(self::once())
            ->method('getId')
            ->willReturn($id);
        $page->expects(self::never())
            ->method('getClass');
        $page->expects(self::exactly(2))
            ->method('getHref')
            ->willReturn($href);
        $page->expects(self::once())
            ->method('getTarget')
            ->willReturn($target);
        $page->expects(self::once())
            ->method('getCustomProperties')
            ->willReturn([]);
        $page->expects(self::never())
            ->method('hashCode');
        $page->expects(self::never())
            ->method('getOrder');
        $page->expects(self::never())
            ->method('setParent');

        assert($escapeHtml instanceof EscaperInterface);
        assert($htmlElement instanceof HtmlElementInterface);
        assert($translatePlugin instanceof TranslatorInterface);
        $helper = new Htmlify(new EscapeHtml($escapeHtml), $htmlElement, $translatePlugin);

        assert($page instanceof PageInterface);
        self::assertSame(
            $expected,
            $helper->toHtml('Breadcrumbs', $page, escapeLabel: true, addClassToListItem: true),
        );
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testHtmlifyWithoutTranslatorAndWithClassOnListItem(): void
    {
        $expected = '<a id="breadcrumbs-testIdEscaped" titleEscaped="testTitleTranslatedAndEscaped" hrefEscaped="#Escaped">testLabelEscaped</a>';

        $label        = 'testLabel';
        $escapedLabel = 'testLabelEscaped';
        $title        = 'testTitle';
        $id           = 'testId';
        $href         = '#';
        $target       = null;

        $escapeHtml = $this->createMock(EscaperInterface::class);
        $escapeHtml->expects(self::once())
            ->method('escapeHtml')
            ->with($label)
            ->willReturn($escapedLabel);

        $htmlElement = $this->createMock(HtmlElementInterface::class);
        $htmlElement->expects(self::once())
            ->method('toHtml')
            ->with(
                'a',
                ['id' => 'breadcrumbs-' . $id, 'title' => $title, 'href' => $href],
                $escapedLabel,
            )
            ->willReturn($expected);

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::never())
            ->method('isVisible');
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::once())
            ->method('getLabel')
            ->willReturn($label);
        $page->expects(self::once())
            ->method('getTitle')
            ->willReturn($title);
        $page->expects(self::never())
            ->method('getTextDomain');
        $page->expects(self::once())
            ->method('getId')
            ->willReturn($id);
        $page->expects(self::never())
            ->method('getClass');
        $page->expects(self::exactly(2))
            ->method('getHref')
            ->willReturn($href);
        $page->expects(self::once())
            ->method('getTarget')
            ->willReturn($target);
        $page->expects(self::once())
            ->method('getCustomProperties')
            ->willReturn([]);
        $page->expects(self::never())
            ->method('hashCode');
        $page->expects(self::never())
            ->method('getOrder');
        $page->expects(self::never())
            ->method('setParent');

        assert($escapeHtml instanceof EscaperInterface);
        assert($htmlElement instanceof HtmlElementInterface);
        $helper = new Htmlify(new EscapeHtml($escapeHtml), $htmlElement);

        assert($page instanceof PageInterface);
        self::assertSame(
            $expected,
            $helper->toHtml('Breadcrumbs', $page, escapeLabel: true, addClassToListItem: true),
        );
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testHtmlifyWithoutHref(): void
    {
        $expected = '<span id="breadcrumbs-testIdEscaped" titleEscaped="testTitleTranslatedAndEscaped" classEscaped="testClassEscaped">testLabelTranslatedAndEscaped</span>';

        $label                  = 'testLabel';
        $translatedLabel        = 'testLabelTranslated';
        $escapedTranslatedLabel = 'testLabelTranslatedAndEscaped';
        $title                  = 'testTitle';
        $tranalatedTitle        = 'testTitleTranslated';
        $textDomain             = 'testDomain';
        $id                     = 'testId';
        $class                  = 'test-class';

        $translatePlugin = $this->createMock(TranslatorInterface::class);
        $matcher         = self::exactly(2);
        $translatePlugin->expects($matcher)
            ->method('translate')
            ->willReturnCallback(
                static function (string $message, string | null $textDomainInput = null, string | null $locale = null) use ($matcher, $label, $title, $textDomain, $translatedLabel, $tranalatedTitle): string {
                    match ($matcher->numberOfInvocations()) {
                        1 => self::assertSame($label, $message),
                        default => self::assertSame($title, $message),
                    };

                    self::assertSame($textDomain, $textDomainInput);
                    self::assertNull($locale);

                    return match ($matcher->numberOfInvocations()) {
                        1 => $translatedLabel,
                        default => $tranalatedTitle,
                    };
                },
            );

        $escapeHtml = $this->createMock(EscaperInterface::class);
        $escapeHtml->expects(self::once())
            ->method('escapeHtml')
            ->with($translatedLabel)
            ->willReturn($escapedTranslatedLabel);

        $htmlElement = $this->createMock(HtmlElementInterface::class);
        $htmlElement->expects(self::once())
            ->method('toHtml')
            ->with(
                'span',
                ['id' => 'breadcrumbs-' . $id, 'title' => $tranalatedTitle, 'class' => $class],
                $escapedTranslatedLabel,
            )
            ->willReturn($expected);

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::never())
            ->method('isVisible');
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::once())
            ->method('getLabel')
            ->willReturn($label);
        $page->expects(self::once())
            ->method('getTitle')
            ->willReturn($title);
        $page->expects(self::once())
            ->method('getTextDomain')
            ->willReturn($textDomain);
        $page->expects(self::once())
            ->method('getId')
            ->willReturn($id);
        $page->expects(self::once())
            ->method('getClass')
            ->willReturn($class);
        $page->expects(self::once())
            ->method('getHref')
            ->willReturn('');
        $page->expects(self::never())
            ->method('getTarget');
        $page->expects(self::once())
            ->method('getCustomProperties')
            ->willReturn([]);
        $page->expects(self::never())
            ->method('hashCode');
        $page->expects(self::never())
            ->method('getOrder');
        $page->expects(self::never())
            ->method('setParent');

        assert($escapeHtml instanceof EscaperInterface);
        assert($htmlElement instanceof HtmlElementInterface);
        assert($translatePlugin instanceof TranslatorInterface);
        $helper = new Htmlify(new EscapeHtml($escapeHtml), $htmlElement, $translatePlugin);

        assert($page instanceof PageInterface);
        self::assertSame($expected, $helper->toHtml('Breadcrumbs', $page));
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testHtmlifyWithoutTranslatorAndHref(): void
    {
        $expected = '<span id="breadcrumbs-testIdEscaped" titleEscaped="testTitleTranslatedAndEscaped" classEscaped="testClassEscaped">testLabelEscaped</span>';

        $label        = 'testLabel';
        $escapedLabel = 'testLabelEscaped';
        $title        = 'testTitle';
        $id           = 'testId';
        $class        = 'test-class';

        $escapeHtml = $this->createMock(EscaperInterface::class);
        $escapeHtml->expects(self::once())
            ->method('escapeHtml')
            ->with($label)
            ->willReturn($escapedLabel);

        $htmlElement = $this->createMock(HtmlElementInterface::class);
        $htmlElement->expects(self::once())
            ->method('toHtml')
            ->with(
                'span',
                ['id' => 'breadcrumbs-' . $id, 'title' => $title, 'class' => $class],
                $escapedLabel,
            )
            ->willReturn($expected);

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::never())
            ->method('isVisible');
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::once())
            ->method('getLabel')
            ->willReturn($label);
        $page->expects(self::once())
            ->method('getTitle')
            ->willReturn($title);
        $page->expects(self::never())
            ->method('getTextDomain');
        $page->expects(self::once())
            ->method('getId')
            ->willReturn($id);
        $page->expects(self::once())
            ->method('getClass')
            ->willReturn($class);
        $page->expects(self::once())
            ->method('getHref')
            ->willReturn('');
        $page->expects(self::never())
            ->method('getTarget');
        $page->expects(self::once())
            ->method('getCustomProperties')
            ->willReturn([]);
        $page->expects(self::never())
            ->method('hashCode');
        $page->expects(self::never())
            ->method('getOrder');
        $page->expects(self::never())
            ->method('setParent');

        assert($escapeHtml instanceof EscaperInterface);
        assert($htmlElement instanceof HtmlElementInterface);
        $helper = new Htmlify(new EscapeHtml($escapeHtml), $htmlElement);

        assert($page instanceof PageInterface);
        self::assertSame($expected, $helper->toHtml('Breadcrumbs', $page));
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testHtmlifyWithArrayOfClasses(): void
    {
        $expected = '<a id="breadcrumbs-testIdEscaped" titleEscaped="testTitleTranslatedAndEscaped" classEscaped="testClassEscaped" hrefEscaped="#Escaped" targetEscaped="_blankEscaped" onClick=\'{"a":"b"}\' data-test="test-class1 test-class2">testLabelTranslatedAndEscaped</a>';

        $label                  = 'testLabel';
        $translatedLabel        = 'testLabelTranslated';
        $escapedTranslatedLabel = 'testLabelTranslatedAndEscaped';
        $title                  = 'testTitle';
        $tranalatedTitle        = 'testTitleTranslated';
        $textDomain             = 'testDomain';
        $id                     = 'testId';
        $class                  = 'test-class';
        $href                   = '#';
        $target                 = '_blank';
        $onclick                = (object) ['a' => 'b'];
        $testData               = ['test-class1', 'test-class2'];

        $translatePlugin = $this->createMock(TranslatorInterface::class);
        $matcher         = self::exactly(2);
        $translatePlugin->expects($matcher)
            ->method('translate')
            ->willReturnCallback(
                static function (string $message, string | null $textDomainInput = null, string | null $locale = null) use ($matcher, $label, $title, $textDomain, $translatedLabel, $tranalatedTitle): string {
                    match ($matcher->numberOfInvocations()) {
                        1 => self::assertSame($label, $message),
                        default => self::assertSame($title, $message),
                    };

                    self::assertSame($textDomain, $textDomainInput);
                    self::assertNull($locale);

                    return match ($matcher->numberOfInvocations()) {
                        1 => $translatedLabel,
                        default => $tranalatedTitle,
                    };
                },
            );

        $escapeHtml = $this->createMock(EscaperInterface::class);
        $escapeHtml->expects(self::once())
            ->method('escapeHtml')
            ->with($translatedLabel)
            ->willReturn($escapedTranslatedLabel);

        $htmlElement = $this->createMock(HtmlElementInterface::class);
        $htmlElement->expects(self::once())
            ->method('toHtml')
            ->with(
                'a',
                ['id' => 'breadcrumbs-' . $id, 'title' => $tranalatedTitle, 'class' => $class, 'href' => $href, 'target' => $target, 'onClick' => $onclick, 'data-test' => $testData],
                $escapedTranslatedLabel,
            )
            ->willReturn($expected);

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::never())
            ->method('isVisible');
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::once())
            ->method('getLabel')
            ->willReturn($label);
        $page->expects(self::once())
            ->method('getTitle')
            ->willReturn($title);
        $page->expects(self::once())
            ->method('getTextDomain')
            ->willReturn($textDomain);
        $page->expects(self::once())
            ->method('getId')
            ->willReturn($id);
        $page->expects(self::once())
            ->method('getClass')
            ->willReturn($class);
        $page->expects(self::exactly(2))
            ->method('getHref')
            ->willReturn($href);
        $page->expects(self::once())
            ->method('getTarget')
            ->willReturn($target);
        $page->expects(self::once())
            ->method('getCustomProperties')
            ->willReturn(['onClick' => $onclick, 'data-test' => $testData]);
        $page->expects(self::never())
            ->method('hashCode');
        $page->expects(self::never())
            ->method('getOrder');
        $page->expects(self::never())
            ->method('setParent');

        assert($escapeHtml instanceof EscaperInterface);
        assert($htmlElement instanceof HtmlElementInterface);
        assert($translatePlugin instanceof TranslatorInterface);
        $helper = new Htmlify(new EscapeHtml($escapeHtml), $htmlElement, $translatePlugin);

        assert($page instanceof PageInterface);
        self::assertSame($expected, $helper->toHtml('Breadcrumbs', $page));
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testHtmlifyWithArrayOfClasses2(): void
    {
        $expected = '<a id="breadcrumbs-testIdEscaped" titleEscaped="testTitleTranslatedAndEscaped" classEscaped="testClassEscaped" hrefEscaped="#Escaped" targetEscaped="_blankEscaped" onClick=\'{"a":"b"}\' data-test="test-class1 test-class2">testLabelTranslatedAndEscaped</a>';

        $id         = 'testId';
        $class      = 'test-class';
        $href       = '#';
        $target     = '_blank';
        $onclick    = (object) ['a' => 'b'];
        $testData   = ['test-class1', 'test-class2'];
        $textDomain = 'testDomain';

        $translatePlugin = $this->createMock(TranslatorInterface::class);
        $translatePlugin->expects(self::never())
            ->method('translate');

        $escapeHtml = $this->createMock(EscaperInterface::class);
        $escapeHtml->expects(self::never())
            ->method('escapeHtml');

        $htmlElement = $this->createMock(HtmlElementInterface::class);
        $htmlElement->expects(self::once())
            ->method('toHtml')
            ->with(
                'a',
                ['id' => 'breadcrumbs-' . $id, 'class' => $class, 'href' => $href, 'target' => $target, 'onClick' => $onclick, 'data-test' => $testData],
                '',
            )
            ->willReturn($expected);

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::never())
            ->method('isVisible');
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::once())
            ->method('getLabel')
            ->willReturn(null);
        $page->expects(self::once())
            ->method('getTitle')
            ->willReturn(null);
        $page->expects(self::once())
            ->method('getTextDomain')
            ->willReturn($textDomain);
        $page->expects(self::once())
            ->method('getId')
            ->willReturn($id);
        $page->expects(self::once())
            ->method('getClass')
            ->willReturn($class);
        $page->expects(self::exactly(2))
            ->method('getHref')
            ->willReturn($href);
        $page->expects(self::once())
            ->method('getTarget')
            ->willReturn($target);
        $page->expects(self::once())
            ->method('getCustomProperties')
            ->willReturn(['onClick' => $onclick, 'data-test' => $testData]);
        $page->expects(self::never())
            ->method('hashCode');
        $page->expects(self::never())
            ->method('getOrder');
        $page->expects(self::never())
            ->method('setParent');

        assert($escapeHtml instanceof EscaperInterface);
        assert($htmlElement instanceof HtmlElementInterface);
        assert($translatePlugin instanceof TranslatorInterface);
        $helper = new Htmlify(new EscapeHtml($escapeHtml), $htmlElement, $translatePlugin);

        assert($page instanceof PageInterface);
        self::assertSame($expected, $helper->toHtml('Breadcrumbs', $page));
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testHtmlifyWithArrayOfClasses3(): void
    {
        $expected = '<a id="breadcrumbs-testIdEscaped" classEscaped="testClassEscaped" hrefEscaped="#Escaped" targetEscaped="_blankEscaped" onClick=\'{"a":"b"}\' data-test="test-class1 test-class2">testLabelTranslatedAndEscaped</a>';

        $id       = 'testId';
        $class    = 'test-class';
        $href     = '#';
        $target   = '_blank';
        $onclick  = (object) ['a' => 'b'];
        $testData = ['test-class1', 'test-class2'];

        $escapeHtml = $this->createMock(EscaperInterface::class);
        $escapeHtml->expects(self::never())
            ->method('escapeHtml');

        $htmlElement = $this->createMock(HtmlElementInterface::class);
        $htmlElement->expects(self::once())
            ->method('toHtml')
            ->with(
                'a',
                ['id' => 'breadcrumbs-' . $id, 'class' => $class, 'href' => $href, 'target' => $target, 'onClick' => $onclick, 'data-test' => $testData],
                '',
            )
            ->willReturn($expected);

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::never())
            ->method('isVisible');
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::once())
            ->method('getLabel')
            ->willReturn(null);
        $page->expects(self::once())
            ->method('getTitle')
            ->willReturn(null);
        $page->expects(self::never())
            ->method('getTextDomain');
        $page->expects(self::once())
            ->method('getId')
            ->willReturn($id);
        $page->expects(self::once())
            ->method('getClass')
            ->willReturn($class);
        $page->expects(self::exactly(2))
            ->method('getHref')
            ->willReturn($href);
        $page->expects(self::once())
            ->method('getTarget')
            ->willReturn($target);
        $page->expects(self::once())
            ->method('getCustomProperties')
            ->willReturn(['onClick' => $onclick, 'data-test' => $testData]);
        $page->expects(self::never())
            ->method('hashCode');
        $page->expects(self::never())
            ->method('getOrder');
        $page->expects(self::never())
            ->method('setParent');

        assert($escapeHtml instanceof EscaperInterface);
        assert($htmlElement instanceof HtmlElementInterface);
        $helper = new Htmlify(new EscapeHtml($escapeHtml), $htmlElement);

        assert($page instanceof PageInterface);
        self::assertSame($expected, $helper->toHtml('Breadcrumbs', $page));
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testHtmlifyWithArrayOfClassesAndAttributes(): void
    {
        $expected = '<a id="breadcrumbs-testIdEscaped" classEscaped="testClassEscaped" hrefEscaped="#Escaped" targetEscaped="_blankEscaped" onClick=\'{"a":"b"}\' data-test="test-class1 test-class2">testLabelTranslatedAndEscaped</a>';

        $id         = 'testId';
        $class      = 'test-class';
        $href       = '#';
        $target     = '_blank';
        $onclick    = (object) ['a' => 'b'];
        $testData   = ['test-class1', 'test-class2'];
        $attributes = ['data-bs-toggle' => 'dropdown', 'role' => 'button', 'aria-expanded' => 'false'];

        $escapeHtml = $this->createMock(EscaperInterface::class);
        $escapeHtml->expects(self::never())
            ->method('escapeHtml');

        $htmlElement = $this->createMock(HtmlElementInterface::class);
        $htmlElement->expects(self::once())
            ->method('toHtml')
            ->with(
                'a',
                ['id' => 'breadcrumbs-' . $id, 'class' => $class, 'href' => $href, 'target' => $target, 'onClick' => $onclick, 'data-test' => $testData] + $attributes,
                '',
            )
            ->willReturn($expected);

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::never())
            ->method('isVisible');
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::once())
            ->method('getLabel')
            ->willReturn(null);
        $page->expects(self::once())
            ->method('getTitle')
            ->willReturn(null);
        $page->expects(self::never())
            ->method('getTextDomain');
        $page->expects(self::once())
            ->method('getId')
            ->willReturn($id);
        $page->expects(self::once())
            ->method('getClass')
            ->willReturn($class);
        $page->expects(self::exactly(2))
            ->method('getHref')
            ->willReturn($href);
        $page->expects(self::once())
            ->method('getTarget')
            ->willReturn($target);
        $page->expects(self::once())
            ->method('getCustomProperties')
            ->willReturn(
                ['onClick' => $onclick, 'data-test' => $testData, 'data-empty' => '', 'data-object' => new ArrayObject()],
            );
        $page->expects(self::never())
            ->method('hashCode');
        $page->expects(self::never())
            ->method('getOrder');
        $page->expects(self::never())
            ->method('setParent');

        assert($escapeHtml instanceof EscaperInterface);
        assert($htmlElement instanceof HtmlElementInterface);
        $helper = new Htmlify(new EscapeHtml($escapeHtml), $htmlElement);

        assert($page instanceof PageInterface);
        self::assertSame(
            $expected,
            $helper->toHtml(
                'Breadcrumbs',
                $page,
                escapeLabel: true,
                addClassToListItem: false,
                attributes: $attributes,
            ),
        );
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testHtmlifyWithArrayOfClassesAndAttributes2(): void
    {
        $expected = '<button id="breadcrumbs-testIdEscaped" classEscaped="testClassEscaped" onClick=\'{"a":"b"}\' data-test="test-class1 test-class2">testLabelTranslatedAndEscaped</button>';

        $id         = 'testId';
        $class      = 'test-class';
        $onclick    = (object) ['a' => 'b'];
        $testData   = ['test-class1', 'test-class2'];
        $attributes = ['data-bs-toggle' => 'dropdown', 'role' => 'button', 'aria-expanded' => 'false'];

        $escapeHtml = $this->createMock(EscaperInterface::class);
        $escapeHtml->expects(self::never())
            ->method('escapeHtml');

        $htmlElement = $this->createMock(HtmlElementInterface::class);
        $htmlElement->expects(self::once())
            ->method('toHtml')
            ->with(
                'button',
                ['id' => 'breadcrumbs-' . $id, 'class' => $class, 'onClick' => $onclick, 'data-test' => $testData] + $attributes,
                '',
            )
            ->willReturn($expected);

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::never())
            ->method('isVisible');
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::once())
            ->method('getLabel')
            ->willReturn(null);
        $page->expects(self::once())
            ->method('getTitle')
            ->willReturn(null);
        $page->expects(self::never())
            ->method('getTextDomain');
        $page->expects(self::once())
            ->method('getId')
            ->willReturn($id);
        $page->expects(self::once())
            ->method('getClass')
            ->willReturn($class);
        $page->expects(self::never())
            ->method('getHref');
        $page->expects(self::never())
            ->method('getTarget');
        $page->expects(self::once())
            ->method('getCustomProperties')
            ->willReturn(['onClick' => $onclick, 'data-test' => $testData]);
        $page->expects(self::never())
            ->method('hashCode');
        $page->expects(self::never())
            ->method('getOrder');
        $page->expects(self::never())
            ->method('setParent');

        assert($escapeHtml instanceof EscaperInterface);
        assert($htmlElement instanceof HtmlElementInterface);
        $helper = new Htmlify(new EscapeHtml($escapeHtml), $htmlElement);

        assert($page instanceof PageInterface);
        self::assertSame(
            $expected,
            $helper->toHtml(
                'Breadcrumbs',
                $page,
                escapeLabel: true,
                addClassToListItem: false,
                attributes: $attributes,
                convertToButton: true,
            ),
        );
    }

    /**
     * @throws Exception
     * @throws RuntimeException
     * @throws InvalidArgumentException
     */
    public function testHtmlifyWithArrayOfClassesAndAttributes3(): void
    {
        $expected = '<span id="breadcrumbs-testIdEscaped" classEscaped="testClassEscaped" onClick=\'{"a":"b"}\' data-test="test-class1 test-class2">testLabelTranslatedAndEscaped</span>';

        $id         = 'testId';
        $class      = 'test-class';
        $onclick    = (object) ['a' => 'b'];
        $testData   = ['test-class1', 'test-class2'];
        $attributes = ['data-bs-toggle' => 'dropdown', 'role' => 'button', 'aria-expanded' => 'false'];

        $escapeHtml = $this->createMock(EscaperInterface::class);
        $escapeHtml->expects(self::never())
            ->method('escapeHtml');

        $htmlElement = $this->createMock(HtmlElementInterface::class);
        $htmlElement->expects(self::once())
            ->method('toHtml')
            ->with(
                'span',
                ['id' => 'breadcrumbs-' . $id, 'class' => $class, 'onClick' => $onclick, 'data-test' => $testData] + $attributes,
                '',
            )
            ->willReturn($expected);

        $page = $this->createMock(PageInterface::class);
        $page->expects(self::never())
            ->method('isVisible');
        $page->expects(self::never())
            ->method('getResource');
        $page->expects(self::never())
            ->method('getPrivilege');
        $page->expects(self::never())
            ->method('getParent');
        $page->expects(self::once())
            ->method('getLabel')
            ->willReturn(null);
        $page->expects(self::once())
            ->method('getTitle')
            ->willReturn(null);
        $page->expects(self::never())
            ->method('getTextDomain');
        $page->expects(self::once())
            ->method('getId')
            ->willReturn($id);
        $page->expects(self::once())
            ->method('getClass')
            ->willReturn($class);
        $page->expects(self::once())
            ->method('getHref')
            ->willReturn('');
        $page->expects(self::never())
            ->method('getTarget');
        $page->expects(self::once())
            ->method('getCustomProperties')
            ->willReturn(['onClick' => $onclick, 'data-test' => $testData]);
        $page->expects(self::never())
            ->method('hashCode');
        $page->expects(self::never())
            ->method('getOrder');
        $page->expects(self::never())
            ->method('setParent');

        assert($escapeHtml instanceof EscaperInterface);
        assert($htmlElement instanceof HtmlElementInterface);
        $helper = new Htmlify(new EscapeHtml($escapeHtml), $htmlElement);

        assert($page instanceof PageInterface);
        self::assertSame(
            $expected,
            $helper->toHtml(
                'Breadcrumbs',
                $page,
                escapeLabel: true,
                addClassToListItem: false,
                attributes: $attributes,
                convertToButton: false,
            ),
        );
    }
}
