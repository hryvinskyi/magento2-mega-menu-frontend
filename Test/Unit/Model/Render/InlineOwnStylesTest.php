<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\InlineOwnStyles;
use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuOwnStyles;
use Magento\Framework\Escaper;
use Magento\Framework\Math\Random;
use Magento\Framework\View\Helper\SecureHtmlRender\HtmlRenderer;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
use PHPUnit\Framework\TestCase;

class InlineOwnStylesTest extends TestCase
{
    public function testThePreviewCanRemoveTheInitialDraftRulesIndependentlyOfTheTheme(): void
    {
        $styles = $this->createStub(MenuOwnStyles::class);
        $styles->method('of')->willReturn('nav{color:red}');
        $escaper = $this->createStub(Escaper::class);
        $escaper->method('escapeHtmlAttr')->willReturnArgument(0);
        $tags = new SecureHtmlRenderer(new HtmlRenderer($escaper), new Random());
        $inline = new InlineOwnStyles($styles, $tags);

        self::assertSame(
            '<style data-mm-own="">nav{color:red}</style>',
            $inline->tagOf($this->createStub(WrittenMenuInterface::class), null)
        );
    }
}
