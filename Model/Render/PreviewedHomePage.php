<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Magento\Cms\Helper\Page as CmsPages;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\View\Result\Page as ResultPage;
use Magento\Framework\View\Result\PageFactory;

/**
 * A draft is shown in the page the store view calls home
 *
 * The page is built the way the store view builds it for a visitor who asks for it — the shop's own page building,
 * which brings the page's own layout, its content and the design it was given — so the menu is read against the
 * page it will really stand in. The render's own layout is among the handles of that page, because a page of the
 * shop carries the handles of the request it answers, which is this one: the draft keeps the place the header keeps
 * for a menu, and the blocks of the render still say no copy of them may be kept.
 *
 * Where the shop cannot show that page — the setting names none, or names one that was taken down or taken out of
 * this store view — the render is a page of the store view with nothing in its content area, rather than a page not
 * found: a person came to see a menu, and a missing home page is no reason to withhold it.
 */
class PreviewedHomePage implements PreviewedPageInterface
{
    /**
     * @param RenderedRequest $rendered
     * @param HomePage $home
     * @param CmsPages $pages The shop's own building of a page from its content
     * @param PageFactory $results
     */
    public function __construct(
        private readonly RenderedRequest $rendered,
        private readonly HomePage $home,
        private readonly CmsPages $pages,
        private readonly PageFactory $results
    ) {
    }

    /**
     * @inheritDoc
     */
    public function pageOf(ActionInterface $render): ResultPage
    {
        $home = $this->home->idIn($this->rendered->storeId());
        $page = $home === null ? null : $this->pages->prepareResultPage($render, $home);

        return $page instanceof ResultPage ? $page : $this->results->create();
    }
}
