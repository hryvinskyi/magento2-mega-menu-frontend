<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Block;

use Hryvinskyi\MegaMenuFrontend\Model\Render\RenderedRequest;
use Hryvinskyi\MegaMenuFrontend\Model\Render\SearchScriptTag;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Context;

/** Loads the script that counts a search, on the page of the search's results and nowhere else. */
class SearchScript extends AbstractBlock
{
    /**
     * @param Context $context
     * @param RenderedRequest $page
     * @param SearchScriptTag $tag
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly RenderedRequest $page,
        private readonly SearchScriptTag $tag,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Print the tag that loads the script
     *
     * @return string
     */
    protected function _toHtml(): string
    {
        return $this->tag->tag($this->page->storeId());
    }
}
