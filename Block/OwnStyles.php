<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Block;

use Hryvinskyi\MegaMenuFrontend\Model\Render\StylesAnswer;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Context;

/**
 * Prints the own stylesheet of the menu the request's address names, and reports its cache tag
 *
 * It holds no rule: the answer finds the menu and its styles. Its tag is what lets the page cache keep the
 * stylesheet and clear it when the menu's own styles change, as it does with a page's blocks.
 */
class OwnStyles extends AbstractBlock implements IdentityInterface
{
    /**
     * @param Context $context
     * @param StylesAnswer $answer
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly StylesAnswer $answer,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Get the cache tags of the stylesheet
     *
     * @return list<string>
     */
    public function getIdentities(): array
    {
        return $this->answer->tags();
    }

    /**
     * Print the stylesheet
     *
     * @return string
     */
    protected function _toHtml(): string
    {
        return $this->answer->css();
    }
}
