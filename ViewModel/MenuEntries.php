<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\ViewModel;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuFrontend\Api\EntryListInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\ElementIds;
use Hryvinskyi\MegaMenuFrontend\Model\Render\EntryClasses;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Partials;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PrintedMenu;
use Hryvinskyi\MegaMenuFrontend\Model\Render\SubmenuRenderers;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What an entry of one printed menu is: its item and link, the icon or picture beside its title, the control and
 * panel of its submenu, and the words that name it to a screen reader
 *
 * The templates of an entry and of a panel's head receive one as `$view`; the template of a kind of submenu that
 * holds entries receives it as `$entries`, which reads it through `EntryListInterface`. What stands inside a
 * panel beyond its head is the submenu kind's own (`MenuPanels`).
 *
 * @api
 */
class MenuEntries implements EntryListInterface, ArgumentInterface
{
    private const ENTRY_TEMPLATE = 'Hryvinskyi_MegaMenuFrontend::menu/entry.phtml';
    private const HEAD_TEMPLATE = 'Hryvinskyi_MegaMenuFrontend::menu/head.phtml';
    private const PANEL = 'mm__panel';

    /**
     * @param EntryClasses $classes
     * @param ElementIds $ids
     * @param SubmenuRenderers $submenus
     * @param Partials $partials
     * @param MenuPanelsFactory $panelViews
     * @param PrintedMenu $printed The print these entries belong to
     */
    public function __construct(
        private readonly EntryClasses $classes,
        private readonly ElementIds $ids,
        private readonly SubmenuRenderers $submenus,
        private readonly Partials $partials,
        private readonly MenuPanelsFactory $panelViews,
        private readonly PrintedMenu $printed
    ) {
    }

    /**
     * Get the entries of the bar
     *
     * @return list<WrittenEntryInterface>
     */
    public function getEntries(): array
    {
        return $this->printed->entries();
    }

    /**
     * The stamp travels inside the panel so it survives insertion into an older bar.
     *
     * @return string
     */
    public function getPanelHash(): string
    {
        return $this->printed->menu()->getHead()->getSubmenusHash();
    }

    /**
     * @inheritDoc
     */
    public function render(WrittenEntryInterface $entry): string
    {
        return $this->partials->render(self::ENTRY_TEMPLATE, ['view' => $this, 'entry' => $entry]);
    }

    /**
     * Get the classes of an entry's item
     *
     * @param WrittenEntryInterface $entry
     * @return string
     */
    public function getItemClasses(WrittenEntryInterface $entry): string
    {
        return $this->classes->ofItem($entry, $this->printed->family()?->getCode());
    }

    /**
     * Get the classes of an entry's link
     *
     * @param WrittenLinkInterface $link
     * @return string
     */
    public function getLinkClasses(WrittenLinkInterface $link): string
    {
        return $this->classes->ofLink($link);
    }

    /**
     * Get the classes of an entry's title: its link, its text, or the control of its submenu
     *
     * @param WrittenEntryInterface $entry
     * @param WrittenLinkInterface|null $link The link the title is, when it is one
     * @return string
     */
    public function getTitleClasses(WrittenEntryInterface $entry, ?WrittenLinkInterface $link): string
    {
        return $this->classes->ofTitle($entry, $link);
    }

    /**
     * Render the icon or the picture an entry shows beside its title
     *
     * @param WrittenEntryInterface $entry
     * @return string '' when the entry shows neither, or its icon has no drawing
     */
    public function renderBeside(WrittenEntryInterface $entry): string
    {
        return $this->printed->beside($entry);
    }

    /**
     * Whether a submenu opens on click, so that an entry's title is the control of its submenu
     *
     * @return bool
     */
    public function opensOnClick(): bool
    {
        return $this->printed->design()->getTrigger() === MenuDesignInterface::TRIGGER_CLICK;
    }

    /**
     * Whether the panels of the bar are printed with their heads only, for the page's script to fill with the
     * submenus it asks for
     *
     * @return bool
     */
    public function hasEmptyPanels(): bool
    {
        return $this->printed->panelsAreEmpty();
    }

    /**
     * Get the id of the panel an entry's control opens
     *
     * @param WrittenEntryInterface $entry
     * @return string
     */
    public function getPanelId(WrittenEntryInterface $entry): string
    {
        return $this->ids->panel($this->printed->code(), $this->printed->idSuffix(), $entry->getKey());
    }

    /**
     * Get the classes of an entry's panel
     *
     * @param WrittenEntryInterface $entry
     * @return string
     */
    public function getPanelClasses(WrittenEntryInterface $entry): string
    {
        $submenu = $entry->getSubmenu();
        $own = $submenu === null ? '' : ($this->submenus->get($submenu->getKind())?->getPanelClasses($submenu) ?? '');

        return $own === '' ? self::PANEL : self::PANEL . ' ' . $own;
    }

    /**
     * Get the name an entry's panel goes by as a region of the page
     *
     * A dropdown is a list of links beside its control and needs none.
     *
     * @param WrittenEntryInterface $entry
     * @return string The entry's title; '' for the panel of a dropdown
     */
    public function getPanelLabel(WrittenEntryInterface $entry): string
    {
        $kind = $entry->getSubmenu()?->getKind() ?? WrittenSubmenuInterface::DROPDOWN;

        return $kind === WrittenSubmenuInterface::DROPDOWN ? '' : $entry->getTitle();
    }

    /**
     * Render the head an entry's panel starts with
     *
     * @param WrittenEntryInterface $entry
     * @return string
     */
    public function renderHead(WrittenEntryInterface $entry): string
    {
        return $this->partials->render(self::HEAD_TEMPLATE, ['view' => $this, 'entry' => $entry]);
    }

    /**
     * Render what an entry's panel holds: its head, then the submenu as its kind prints it
     *
     * @param WrittenEntryInterface $entry
     * @return string
     */
    public function renderPanelContent(WrittenEntryInterface $entry): string
    {
        $head = $this->renderHead($entry);
        $submenu = $entry->getSubmenu();
        $renderer = $submenu === null ? null : $this->submenus->get($submenu->getKind());
        if ($renderer === null) {
            return $head;
        }

        $panel = $this->panelViews->create(['printed' => $this->printed, 'head' => $entry->getLink()]);

        return $head . $panel->renderSubmenu($renderer->getTemplate(), $entry, $this);
    }

    /**
     * Get what the control of a closed submenu reads to a screen reader
     *
     * @param WrittenEntryInterface $entry
     * @return string
     */
    public function getShowText(WrittenEntryInterface $entry): string
    {
        return $this->printed->showText($entry->getTitle());
    }

    /**
     * Get what the control of an open submenu reads to a screen reader
     *
     * @param WrittenEntryInterface $entry
     * @return string
     */
    public function getHideText(WrittenEntryInterface $entry): string
    {
        return $this->printed->hideText($entry->getTitle());
    }

    /**
     * Get the text of the link at the head of a panel that leads to the entry's own target
     *
     * It is "All ‹title›" for a category and the title alone for anything else.
     *
     * @param WrittenEntryInterface $entry
     * @return string
     */
    public function getAllText(WrittenEntryInterface $entry): string
    {
        return $this->printed->allText($entry->getTitle(), $entry->getLink(), null);
    }
}
