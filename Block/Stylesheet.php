<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Block;

use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuStyles;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Context;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Links the full stylesheet of the header's menu, at the end of the page
 *
 * A stylesheet link holds back the paint of everything that follows it; at the end of the page nothing does, so the
 * page paints with the menu's critical style and the full sheet arrives after, without a script. It is the theme
 * family's one stylesheet, the same whatever breakpoint the menu's bar starts at: the page links nothing that
 * depends on the menu itself, whose print may be kept apart from the page and replaced without the page.
 */
class Stylesheet extends AbstractBlock
{
    /**
     * @param Context $context
     * @param MenuStyles $styles
     * @param ThemeFamiliesInterface $families
     * @param StoreManagerInterface $stores
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly MenuStyles $styles,
        private readonly ThemeFamiliesInterface $families,
        private readonly StoreManagerInterface $stores,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Print the link, or nothing when the store view's theme family brings no stylesheet
     *
     * @return string
     */
    protected function _toHtml(): string
    {
        return $this->styles->stylesheet($this->families->ofStore((int)$this->stores->getStore()->getId()));
    }
}
