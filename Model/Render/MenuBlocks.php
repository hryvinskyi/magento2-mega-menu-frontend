<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;

/**
 * The blocks of one kind a written menu holds, wherever they stand
 *
 * A block stands in a column of a panel or of a tab; a panel opens under an entry of the bar or of a dropdown. A
 * renderer that prepares what all blocks of its kind print at once — one read for the whole print rather than one
 * per block — finds them here.
 */
class MenuBlocks
{
    /**
     * Get the blocks of a kind, in the order the menu prints them
     *
     * @param WrittenMenuInterface $menu
     * @param string $kind
     * @return list<WrittenBlockInterface>
     */
    public function ofKind(WrittenMenuInterface $menu, string $kind): array
    {
        $blocks = [];
        foreach ($menu->getEntries() as $entry) {
            $this->collect($entry, $kind, $blocks);
        }

        return $blocks;
    }

    /**
     * Add the blocks of a kind under an entry
     *
     * @param WrittenEntryInterface $entry
     * @param string $kind
     * @param list<WrittenBlockInterface> $blocks
     * @return void
     */
    private function collect(WrittenEntryInterface $entry, string $kind, array &$blocks): void
    {
        $submenu = $entry->getSubmenu();
        if ($submenu === null) {
            return;
        }
        $columns = $submenu->getColumns();
        foreach ($submenu->getTabs() as $tab) {
            $columns = [...$columns, ...$tab->getColumns()];
        }
        foreach ($columns as $column) {
            $this->collectInColumn($column, $kind, $blocks);
        }
        foreach ($submenu->getEntries() as $child) {
            $this->collect($child, $kind, $blocks);
        }
    }

    /**
     * Add the blocks of a kind of a column
     *
     * @param WrittenColumnInterface $column
     * @param string $kind
     * @param list<WrittenBlockInterface> $blocks
     * @return void
     */
    private function collectInColumn(WrittenColumnInterface $column, string $kind, array &$blocks): void
    {
        foreach ($column->getBlocks() as $block) {
            if ($block->getKind() === $kind) {
                $blocks[] = $block;
            }
        }
    }
}
