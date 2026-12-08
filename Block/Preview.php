<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Block;

use Hryvinskyi\MegaMenuFrontend\Api\MenuPrintInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewAnswer;
use Hryvinskyi\MegaMenuFrontend\ViewModel\MenuEntries;
use Hryvinskyi\MegaMenuFrontend\ViewModel\MenuNav;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * Prints the draft the address of the request asks for, through the template that prints a published menu
 *
 * It holds no rule: it asks the render of the answer, so a draft is printed by the same template, the same
 * partials and the same styles as the store view's published menu — which is the whole point of showing the
 * storefront's own render rather than a drawing of it.
 *
 * It declares no lifetime and no cache key, so no copy of it is kept: a draft changes while a person edits it, and
 * a copy from a moment ago would be read as the draft. Where the store view shows no mega menu at all, it says so
 * instead of printing an empty bar.
 */
class Preview extends Template implements MenuPrintInterface
{
    /**
     * @var string
     */
    protected $_template = 'Hryvinskyi_MegaMenuFrontend::menu.phtml';

    /**
     * What is printed where the store view shows no mega menu
     */
    private const NOTHING_SHOWN = 'Hryvinskyi_MegaMenuFrontend::preview/nothing.phtml';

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

    /**
     * @inheritDoc
     */
    public function getEntries(): ?MenuEntries
    {
        return $this->answer->views()?->entries();
    }

    /**
     * Get the template that prints the answer: the menu's own, or the one that says the store view shows none
     *
     * @return string
     */
    public function getTemplate(): string
    {
        return $this->answer->views() === null ? self::NOTHING_SHOWN : (string)parent::getTemplate();
    }
}
