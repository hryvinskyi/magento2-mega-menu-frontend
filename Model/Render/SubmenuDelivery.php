<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuLoadingInterface;

/**
 * Which way a menu's submenus reach the page: written with it, or asked for when the visitor first heads for the menu
 *
 * The menu's own choice wins; a menu without one follows the store view's setting. The submenus are written with the
 * page whatever is chosen when the store view's script adapter starts no script — without a script nothing could
 * ask for them, and a visitor without one still reaches every link — and when no item of the bar has a submenu.
 */
class SubmenuDelivery
{
    /**
     * @param MenuLoadingInterface $config
     * @param AdapterBootstraps $bootstraps
     */
    public function __construct(
        private readonly MenuLoadingInterface $config,
        private readonly AdapterBootstraps $bootstraps
    ) {
    }

    /**
     * Get the way a menu's submenus reach the page
     *
     * @param WrittenHeadInterface $head
     * @return string MenuDesignInterface::SUBMENUS_PAGE or MenuDesignInterface::SUBMENUS_NEEDED
     */
    public function of(WrittenHeadInterface $head): string
    {
        if (!$head->hasSubmenus() || !$this->startsAScript($head->getStoreId())) {
            return MenuDesignInterface::SUBMENUS_PAGE;
        }
        $choice = $head->getSubmenus() !== '' ? $head->getSubmenus() : $this->config->getSubmenus($head->getStoreId());

        return $choice === MenuDesignInterface::SUBMENUS_NEEDED
            ? MenuDesignInterface::SUBMENUS_NEEDED
            : MenuDesignInterface::SUBMENUS_PAGE;
    }

    /**
     * Whether the store view's script adapter starts a script on the menu
     *
     * @param int $storeId
     * @return bool
     */
    private function startsAScript(int $storeId): bool
    {
        return ($this->bootstraps->ofStore($storeId)?->getTemplate() ?? '') !== '';
    }
}
