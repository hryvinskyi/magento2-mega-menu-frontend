<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Observer;

use Hryvinskyi\MegaMenuFrontend\Block\Menu;
use Hryvinskyi\MegaMenuFrontend\Model\Render\OutlineAccess;
use Magento\Framework\DataObject;
use Magento\Framework\Escaper;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

/** Only the store-wide link may enter a cached page or fragment. */
class LinkOutline implements ObserverInterface
{
    /**
     * @param OutlineAccess $access
     * @param StoreManagerInterface $stores
     * @param UrlInterface $urls
     * @param Escaper $escaper
     */
    public function __construct(
        private readonly OutlineAccess $access,
        private readonly StoreManagerInterface $stores,
        private readonly UrlInterface $urls,
        private readonly Escaper $escaper
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        $block = $observer->getEvent()->getData('block');
        if (!$block instanceof Menu || !$this->access->enabled((int)$this->stores->getStore()->getId())) {
            return;
        }

        $transport = $observer->getEvent()->getData('transport');
        if (!$transport instanceof DataObject) {
            return;
        }
        $html = $transport->getData('html');
        if (!is_string($html) || $html === '') {
            return;
        }
        $head = $block->getMenu()?->getHead();
        if ($head === null) {
            return;
        }
        $url = $this->urls->getUrl('mega_menu/outline/index', [
            '_nosid' => true,
            '_query' => ['menu' => $head->getCode()],
        ]);
        $transport->setData('html', $html . '<link rel="stylesheet" href="' . $this->escaper->escapeUrl($url) . '">');
    }
}
