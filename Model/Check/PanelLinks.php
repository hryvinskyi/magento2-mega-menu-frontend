<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Check;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;

/**
 * How many links a panel holds, those of all its tabs and of the submenus inside it
 *
 * Each destination counts where it appears; a label that leads nowhere is none.
 */
class PanelLinks
{
    /**
     * Count the links of a panel
     *
     * @param WrittenSubmenuInterface $submenu
     * @return int
     */
    public function in(WrittenSubmenuInterface $submenu): int
    {
        $count = $this->ofEntries($submenu->getEntries()) + $this->ofColumns($submenu->getColumns());
        foreach ($submenu->getTabs() as $tab) {
            $count += $this->destination($tab->getLink()) + $this->ofColumns($tab->getColumns());
        }

        return $count;
    }

    /**
     * Count the links in the columns' blocks, including the link to all items and the block's own destination
     *
     * @param list<WrittenColumnInterface> $columns
     * @return int
     */
    private function ofColumns(array $columns): int
    {
        $count = 0;
        foreach ($columns as $column) {
            foreach ($column->getBlocks() as $block) {
                $count += $this->ofEntries($block->getEntries())
                    + $this->destination($block->getAll()?->getLink())
                    + $this->destination($block->getLink());
            }
        }

        return $count;
    }

    /**
     * Count the links of entries, and those below an entry even when it is a label itself
     *
     * @param list<WrittenEntryInterface> $entries
     * @return int
     */
    private function ofEntries(array $entries): int
    {
        $count = 0;
        foreach ($entries as $entry) {
            $submenu = $entry->getSubmenu();
            $count += $this->destination($entry->getLink()) + ($submenu === null ? 0 : $this->in($submenu));
        }

        return $count;
    }

    /**
     * What a written link adds to the count
     *
     * @param WrittenLinkInterface|null $link
     * @return int
     */
    private function destination(?WrittenLinkInterface $link): int
    {
        return trim($link?->getUrl() ?? '') === '' ? 0 : 1;
    }
}
