<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Observer;

use Hryvinskyi\MegaMenuFrontend\Model\Placement\HeaderMenu;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\View\LayoutInterface;

/**
 * Adds the layout handle of the header's menu before the layout's handles are loaded
 *
 * The event is fired for a page and for the page cache's fragment request alike, so both build the same header.
 */
class PlaceHeaderMenu implements ObserverInterface
{
    /**
     * @param HeaderMenu $headerMenu
     */
    public function __construct(
        private readonly HeaderMenu $headerMenu
    ) {
    }

    /**
     * Add the handle when the header of the store view shows a menu
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $layout = $observer->getEvent()->getData('layout');
        $action = $observer->getEvent()->getData('full_action_name');
        if ($layout instanceof LayoutInterface && $this->headerMenu->isShown(is_string($action) ? $action : '')) {
            $layout->getUpdate()->addHandle(HeaderMenu::HANDLE);
        }
    }
}
