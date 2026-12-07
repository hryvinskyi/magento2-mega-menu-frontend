<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;
use Magento\Framework\Escaper;

/**
 * Marks the link to the page being viewed in a menu printed once for every page
 *
 * The template prints on each link the target the written link carries (`data-mm-target`, escaped as an
 * attribute), in the form the written link's contract publishes; the printed menu is cached without a mark, and
 * the mark is added to whatever copy a page gets, cached or fresh.
 */
class CurrentPageMark
{
    private const ATTRIBUTE = 'data-mm-target="%s"';
    private const MARK = ' aria-current="page"';

    /**
     * @param Escaper $escaper
     */
    public function __construct(
        private readonly Escaper $escaper
    ) {
    }

    /**
     * Get what a link to the page being viewed names
     *
     * @param int|null $categoryId The category whose page is viewed; null on any other page
     * @param string|null $cmsPage The identifier of the CMS page viewed; null on any other page
     * @return string '' when the page is neither
     */
    public function targetOf(?int $categoryId, ?string $cmsPage): string
    {
        if ($categoryId !== null) {
            return WrittenLinkInterface::TARGET_CATEGORY . $categoryId;
        }

        return $cmsPage === null || $cmsPage === '' ? '' : WrittenLinkInterface::TARGET_CMS_PAGE . $cmsPage;
    }

    /**
     * Mark the links that lead to the page being viewed
     *
     * @param string $html The printed menu
     * @param string $target What a link to the page names; '' marks nothing
     * @return string
     */
    public function mark(string $html, string $target): string
    {
        if ($target === '') {
            return $html;
        }
        $attribute = sprintf(self::ATTRIBUTE, $this->escaper->escapeHtmlAttr($target));

        return str_replace($attribute, $attribute . self::MARK, $html);
    }
}
