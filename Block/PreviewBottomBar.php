<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Block;

use Hryvinskyi\MegaMenuFrontend\Api\NavPrintInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewAnswer;
use Hryvinskyi\MegaMenuFrontend\ViewModel\MenuNav;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * Prints the bottom bar of the draft the address of the request asks for, at the end of the render's page, where a
 * published menu's stands
 *
 * It holds no rule and keeps no copy of what it prints, as the block that prints the draft itself.
 */
class PreviewBottomBar extends Template implements NavPrintInterface
{
    /**
     * @var string
     */
    protected $_template = 'Hryvinskyi_MegaMenuFrontend::bottom-bar.phtml';

    /**
     * @param Context $context
     * @param PreviewAnswer $answer
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly PreviewAnswer $answer,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * @inheritDoc
     */
    public function getNav(): ?MenuNav
    {
        return $this->answer->views()?->nav();
    }
}
