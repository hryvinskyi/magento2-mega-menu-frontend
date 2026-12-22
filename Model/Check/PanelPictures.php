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
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuFrontend\Api\BlockViewInterface;
use Hryvinskyi\MegaMenuFrontend\Api\PicturedBlockInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\BlockRenderers;
use Hryvinskyi\MegaMenuFrontend\Model\Render\EntryBeside;

/**
 * The pictures one panel prints: those of its blocks, asked of the renderers that print them, and those beside the
 * titles of a dropdown's entries
 *
 * @phpstan-import-type PictureShape from PrintedPicturesInterface
 */
class PanelPictures
{
    /**
     * @param BlockRenderers $renderers
     * @param EntryBeside $beside
     */
    public function __construct(
        private readonly BlockRenderers $renderers,
        private readonly EntryBeside $beside
    ) {
    }

    /**
     * Get the pictures of a panel
     *
     * @param WrittenSubmenuInterface $submenu
     * @param BlockViewInterface $view What the blocks of the panel are printed from
     * @return array{shared: list<PictureShape>, tabs: list<list<PictureShape>>} Those seen whichever tab is open, and
     *     those of each tab
     */
    public function of(WrittenSubmenuInterface $submenu, BlockViewInterface $view): array
    {
        $tabs = [];
        foreach ($submenu->getTabs() as $tab) {
            $tabs[] = $this->ofColumns($tab->getColumns(), $view);
        }

        return [
            'shared' => [
                ...$this->ofEntries($submenu->getEntries()),
                ...$this->ofColumns($submenu->getColumns(), $view),
            ],
            'tabs' => $tabs,
        ];
    }

    /**
     * The pictures the blocks of columns print
     *
     * @param list<WrittenColumnInterface> $columns
     * @param BlockViewInterface $view
     * @return list<PictureShape>
     */
    private function ofColumns(array $columns, BlockViewInterface $view): array
    {
        $pictures = [];
        foreach ($columns as $column) {
            foreach ($column->getBlocks() as $block) {
                $renderer = $this->renderers->get($block->getKind());
                if ($renderer instanceof PicturedBlockInterface) {
                    array_push($pictures, ...$renderer->getPictures($block, $view));
                }
            }
        }

        return $pictures;
    }

    /**
     * The pictures beside the titles of a dropdown's entries, at every depth
     *
     * @param list<WrittenEntryInterface> $entries
     * @return list<PictureShape>
     */
    private function ofEntries(array $entries): array
    {
        $pictures = [];
        foreach ($entries as $entry) {
            $picture = $this->beside->pictureOf($entry, true);
            if ($picture !== []) {
                $pictures[] = $picture;
            }
            array_push($pictures, ...$this->ofEntries($entry->getSubmenu()?->getEntries() ?? []));
        }

        return $pictures;
    }
}
