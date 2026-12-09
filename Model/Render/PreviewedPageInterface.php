<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Magento\Framework\App\ActionInterface;
use Magento\Framework\View\Result\Page as ResultPage;

/**
 * The page of the store view a menu's draft is shown in
 *
 * A menu is read against the page it stands in, so the render of a draft is a whole page of the store view and not a
 * header on a blank sheet. Which page that is, and what it is built from, belongs here and not to the route: the
 * route reads the address, checks what it is allowed to show, and asks for a page.
 *
 * One page is shown today, the one every visitor of the store view reaches first. A render of another page of the
 * shop is another answer to this question, and the route does not change to learn of it.
 */
interface PreviewedPageInterface
{
    /**
     * Get the page the draft is shown in
     *
     * @param ActionInterface $render The render the page is answered by, which the shop's own page building asks for
     * @return ResultPage A page of the store view whatever the shop holds: a person came to see a menu, and the menu
     *         is in the header of whichever page is drawn around it
     */
    public function pageOf(ActionInterface $render): ResultPage;
}
