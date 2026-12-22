<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenTabInterface;

/**
 * Whether the panel of a tab needs a link of its own to the tab's page
 *
 * A click on a tab shows its panel and goes nowhere, so the panel is where the tab's page is reached from. A block of
 * the panel may print that link already; it counts only when both the block and its column are shown on every screen.
 */
class TabAllLink
{
    /**
     * Whether the panel ends with a link to the tab's page
     *
     * @param WrittenTabInterface $tab
     * @return bool False for a tab that leads nowhere, and for one whose blocks lead to its page on every screen
     */
    public function isNeeded(WrittenTabInterface $tab): bool
    {
        $page = $tab->getLink()?->getUrl();
        if ($page === null) {
            return false;
        }
        foreach ($tab->getColumns() as $column) {
            if ($column->getHidden() === [] && $this->leadsTo($column, $page)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether a block of a column, shown on every screen, prints a link to a page as its "All" link
     *
     * @param WrittenColumnInterface $column
     * @param string $page
     * @return bool
     */
    private function leadsTo(WrittenColumnInterface $column, string $page): bool
    {
        foreach ($column->getBlocks() as $block) {
            if ($block->getHidden() === [] && $block->getAll()?->getLink()?->getUrl() === $page) {
                return true;
            }
        }

        return false;
    }
}
