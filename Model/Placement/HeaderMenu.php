<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Placement;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuProviderInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Whether a menu takes the place of the theme's own menu in the header of the current store view
 *
 * It does when the module is on in the store view and a menu is live in its header. The layout handle then leaves
 * the theme's menu block out of the layout rather than hiding it: the page cache asks every block of the layout for
 * its cache tags, and the theme's block loads the whole category tree to answer. A layout that is not a page — an
 * answer a page's script asks for — has no header, and is not asked about: finding the header's menu costs a query.
 */
class HeaderMenu
{
    /**
     * The layout handle that puts the menu in the header in place of the theme's menu
     */
    public const HANDLE = 'hryvinskyi_mega_menu_header';

    /**
     * @param MenuSwitchInterface $config
     * @param WrittenMenuProviderInterface $provider
     * @param StoreManagerInterface $stores
     * @param array<string,string> $notPages The full action names whose layouts are not pages
     */
    public function __construct(
        private readonly MenuSwitchInterface $config,
        private readonly WrittenMenuProviderInterface $provider,
        private readonly StoreManagerInterface $stores,
        private readonly array $notPages = []
    ) {
    }

    /**
     * Whether the header of the current store view shows a menu in the layout of an action
     *
     * @param string $fullActionName
     * @return bool
     */
    public function isShown(string $fullActionName): bool
    {
        if (in_array($fullActionName, $this->notPages, true)) {
            return false;
        }
        $storeId = (int)$this->stores->getStore()->getId();

        return $this->config->isEnabled($storeId) && $this->provider->headOfHeader($storeId) !== null;
    }
}
