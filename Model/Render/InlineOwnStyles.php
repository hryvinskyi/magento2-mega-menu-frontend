<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Magento\Framework\View\Helper\SecureHtmlRenderer;

/**
 * A menu's own styles printed into the page, for a print of a menu that has no stylesheet of its own to link
 *
 * A render of a draft is such a print: the stylesheet a page links is the published menu's. The styles go through
 * the platform's renderer, so the page's content security policy allows them as the platform's own; nothing a
 * menu's styles hold can end the element they are printed in.
 */
class InlineOwnStyles implements OwnStylesInterface
{
    /**
     * @param MenuOwnStyles $styles
     * @param SecureHtmlRenderer $tags
     */
    public function __construct(
        private readonly MenuOwnStyles $styles,
        private readonly SecureHtmlRenderer $tags
    ) {
    }

    /**
     * @inheritDoc
     */
    public function tagOf(WrittenMenuInterface $menu, ?ThemeFamilyInterface $family): string
    {
        $css = $this->styles->of($menu, $family);

        return $css === '' ? '' : $this->tags->renderTag('style', ['data-mm-own' => ''], $css, false);
    }
}
