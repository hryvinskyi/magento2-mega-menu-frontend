<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\ViewModel;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenTabInterface;
use Hryvinskyi\MegaMenuFrontend\Api\EntryListInterface;
use Hryvinskyi\MegaMenuFrontend\Api\SubmenuViewInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\BlockRenderers;
use Hryvinskyi\MegaMenuFrontend\Model\Render\ElementIds;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PanelClasses;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Partials;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PrintedMenu;
use Hryvinskyi\MegaMenuFrontend\Model\Render\TabAllLink;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What stands inside one panel of one printed menu: the columns of a panel or of a tab with their blocks, the tabs
 * over their panels, and a block inside the wrapper that is left out when the block prints nothing
 *
 * The template of a kind of submenu receives one as `$view` and reads it through `SubmenuViewInterface`, which is
 * all such a template needs. The templates of the columns and of a block's wrapper are this package's own and read
 * the class itself, for the classes of a column and of a block and for rendering a block. What a block of a kind
 * prints is that kind's own (`BlockParts` and the kind's renderer).
 *
 * @api
 */
class MenuPanels implements SubmenuViewInterface, ArgumentInterface
{
    private const COLUMNS_TEMPLATE = 'Hryvinskyi_MegaMenuFrontend::menu/columns.phtml';
    private const BLOCK_TEMPLATE = 'Hryvinskyi_MegaMenuFrontend::menu/block.phtml';

    /**
     * @var BlockParts|null
     */
    private ?BlockParts $parts = null;

    /**
     * @param PanelClasses $panelClasses
     * @param ElementIds $ids
     * @param BlockRenderers $blocks
     * @param Partials $partials
     * @param BlockPartsFactory $partViews
     * @param TabAllLink $tabAllLink
     * @param PrintedMenu $printed The print the panel belongs to
     * @param WrittenLinkInterface|null $head The link in the head of the panel; null for none
     */
    public function __construct(
        private readonly PanelClasses $panelClasses,
        private readonly ElementIds $ids,
        private readonly BlockRenderers $blocks,
        private readonly Partials $partials,
        private readonly BlockPartsFactory $partViews,
        private readonly TabAllLink $tabAllLink,
        private readonly PrintedMenu $printed,
        private readonly ?WrittenLinkInterface $head = null
    ) {
    }

    /**
     * Render the content of a submenu of a kind, after its panel's head
     *
     * @param string $template The template of the submenu's kind
     * @param WrittenEntryInterface $entry The entry whose submenu is printed
     * @param EntryListInterface $entries What an entry of a list inside the submenu is printed from
     * @return string
     */
    public function renderSubmenu(string $template, WrittenEntryInterface $entry, EntryListInterface $entries): string
    {
        return $this->partials->render($template, ['view' => $this, 'entry' => $entry, 'entries' => $entries]);
    }

    /**
     * @inheritDoc
     */
    public function renderColumns(array $columns): string
    {
        return $this->partials->render(self::COLUMNS_TEMPLATE, ['view' => $this, 'columns' => $columns]);
    }

    /**
     * Get the classes of a column: its widths and the screens it is not shown on, for the store view's theme family
     *
     * @param WrittenColumnInterface $column
     * @return string
     */
    public function getColumnClasses(WrittenColumnInterface $column): string
    {
        return $this->panelClasses->ofColumn($column, $this->printed->family()?->getCode());
    }

    /**
     * @inheritDoc
     */
    public function getTabId(WrittenTabInterface $tab): string
    {
        return $this->ids->tab($this->printed->code(), $this->printed->idSuffix(), $tab->getKey());
    }

    /**
     * @inheritDoc
     */
    public function getTabPanelId(WrittenTabInterface $tab): string
    {
        return $this->ids->tabPanel($this->printed->code(), $this->printed->idSuffix(), $tab->getKey());
    }

    /**
     * @inheritDoc
     */
    public function getTabAllText(WrittenTabInterface $tab): string
    {
        return $this->tabAllLink->isNeeded($tab)
            ? $this->printed->allText($tab->getTitle(), $tab->getLink(), $tab->getCount())
            : '';
    }

    /**
     * Render a block as its kind prints it, inside the block's wrapper
     *
     * @param WrittenBlockInterface $block
     * @return string '' for a kind no renderer prints, and for a block whose template prints nothing
     */
    public function renderBlock(WrittenBlockInterface $block): string
    {
        $renderer = $this->blocks->get($block->getKind());
        if ($renderer === null) {
            return '';
        }
        $content = $this->partials->render(
            $renderer->getTemplate(),
            ['view' => $this->parts(), 'part' => $block, 'renderer' => $renderer]
        );

        return trim($content) === ''
            ? ''
            : $this->partials->render(self::BLOCK_TEMPLATE, ['view' => $this, 'part' => $block, 'content' => $content]);
    }

    /**
     * Get the classes of a block: its kind and the screens it is not shown on, for the store view's theme family
     *
     * @param WrittenBlockInterface $block
     * @return string
     */
    public function getBlockClasses(WrittenBlockInterface $block): string
    {
        return $this->panelClasses->ofBlock($block, $this->printed->family()?->getCode());
    }

    /**
     * What the parts inside a block are printed from, made on first use
     *
     * @return BlockParts
     */
    private function parts(): BlockParts
    {
        return $this->parts ??= $this->partViews->create([
            'printed' => $this->printed,
            'head' => $this->head,
        ]);
    }
}
