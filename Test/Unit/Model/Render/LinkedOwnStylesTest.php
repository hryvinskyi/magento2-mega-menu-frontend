<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuProviderInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\LinkedOwnStyles;
use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuOwnStyles;
use Hryvinskyi\MegaMenuFrontend\Model\Render\StylesAddress;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
use PHPUnit\Framework\TestCase;

/**
 * The link to a menu's own stylesheet names the content the stylesheet is answered with, which is the whole menu's
 */
class LinkedOwnStylesTest extends TestCase
{
    public function testAVisitorWhoIsShownLessOfTheMenuLinksTheStylesheetOfTheWholeMenu(): void
    {
        $head = $this->createConfiguredStub(
            WrittenHeadInterface::class,
            ['getCode' => 'main-menu', 'getStylesHash' => 'styled']
        );
        $whole = $this->createStub(WrittenMenuInterface::class);
        $shown = $this->createConfiguredStub(WrittenMenuInterface::class, ['getHead' => $head]);
        $provider = $this->createStub(WrittenMenuProviderInterface::class);
        $provider->method('menuOf')->willReturn($whole);
        $styles = $this->createStub(MenuOwnStyles::class);
        $styles->method('of')->willReturnCallback(
            static fn (WrittenMenuInterface $menu): string => $menu === $whole ? 'the whole menu' : 'what is shown'
        );
        $address = $this->createStub(StylesAddress::class);
        $address->method('urlOf')->willReturnCallback(
            static fn (string $code, string $version): string => $code . '?' . $version
        );
        $tags = $this->createStub(SecureHtmlRenderer::class);
        $tags->method('renderTag')->willReturnCallback(
            static fn (string $tag, array $attributes): string => $tag . ' ' . (string)json_encode($attributes['href'])
        );

        self::assertSame(
            'link "main-menu?' . sha1('the whole menu') . '"',
            (new LinkedOwnStyles($provider, $styles, $address, $tags))->tagOf($shown, null)
        );
    }
}
