<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Api;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenTabInterface;

/**
 * What the template of a kind of submenu reads to print what stands inside its panel
 *
 * The template receives one as `$view`: the columns of a panel or of a tab, each with its blocks, the ids that tie a
 * tab to the panel it shows, and the words of the link such a panel ends with. The panel itself, its control and its
 * head are printed for every kind.
 *
 * @api
 */
interface SubmenuViewInterface
{
    /**
     * Print the columns of a panel or of a tab, each with its blocks
     *
     * @param list<WrittenColumnInterface> $columns
     * @return string
     */
    public function renderColumns(array $columns): string;

    /**
     * Get the id of a tab
     *
     * @param WrittenTabInterface $tab
     * @return string
     */
    public function getTabId(WrittenTabInterface $tab): string;

    /**
     * Get the id of the panel a tab shows
     *
     * @param WrittenTabInterface $tab
     * @return string
     */
    public function getTabPanelId(WrittenTabInterface $tab): string;

    /**
     * Get the text of the link to the tab's page that ends the panel the tab shows
     *
     * @param WrittenTabInterface $tab
     * @return string '' when the panel needs none: the tab leads nowhere, or a block of the panel leads to its page
     */
    public function getTabAllText(WrittenTabInterface $tab): string;
}
