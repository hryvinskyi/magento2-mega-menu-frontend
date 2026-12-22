<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Block;

use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewAnswer;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewScriptTag;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Context;

/**
 * Loads the script that tells the screen showing a render of a draft what is done in the menu, and which parts the
 * render's visit hid, handed what it needs to swap in a newer draft
 *
 * Only the render of a draft is laid out with this block, so a page of the shop grows neither the script nor a
 * listener for messages it has no use for. The origin of the screen comes from the signed address of the render, and
 * a request whose address names none is answered with nothing at all.
 */
class PreviewScript extends AbstractBlock
{
    /**
     * @param Context $context
     * @param PreviewAnswer $answer
     * @param PreviewScriptTag $tag
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly PreviewAnswer $answer,
        private readonly PreviewScriptTag $tag,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Print the tag that loads the script, or nothing where the address names no screen
     *
     * @return string
     */
    protected function _toHtml(): string
    {
        return $this->tag->tag(
            $this->answer->editorOrigin(),
            $this->answer->hiddenParts(),
            $this->answer->fragmentAddress(),
            $this->answer->isExpired()
        );
    }
}
