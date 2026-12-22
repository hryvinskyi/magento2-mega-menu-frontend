<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuFrontend\ViewModel\MenuEntries;
use Hryvinskyi\MegaMenuFrontend\ViewModel\MenuEntriesFactory;
use Hryvinskyi\MegaMenuFrontend\ViewModel\MenuNav;
use Hryvinskyi\MegaMenuFrontend\ViewModel\MenuNavFactory;
use Magento\Customer\Api\Data\GroupInterface;

/**
 * The view objects of one printing of a menu, each made on first use over the facts of that print
 *
 * The facts of the print are found once and shared (`PrintedMenu`); the `nav` and the entries are what a block
 * hands its templates, and each of them makes what it hands on in turn. Nothing is made for a print that is taken
 * from a cache and never rendered.
 */
class PrintedViews
{
    /**
     * @var PrintedMenu|null
     */
    private ?PrintedMenu $printed = null;

    /**
     * @var MenuNav|null
     */
    private ?MenuNav $nav = null;

    /**
     * @var MenuEntries|null
     */
    private ?MenuEntries $entries = null;

    /**
     * @param PrintedMenuFactory $prints
     * @param MenuNavFactory $navs
     * @param MenuEntriesFactory $entryViews
     * @param OwnStylesInterface $ownStyles What brings the menu's own styles to the page
     * @param WrittenMenuInterface $menu The menu as the visit is shown it
     * @param string $idSuffix The suffix of this print's element ids; '' for none
     * @param string $submenusUrl The address the page asks the submenus from; '' when they are printed here
     * @param string $submenusKey The key the page's script keeps the submenus it is answered with under
     * @param bool $linksStylesheet Whether the print links the full stylesheet itself, right after its `nav`
     * @param bool $inHeader Whether the menu is printed as the header's
     * @param int $customerGroupId The customer group the menu is printed for
     * @param bool $preview Whether the bar can change its breakpoint without reloading the page
     */
    public function __construct(
        private readonly PrintedMenuFactory $prints,
        private readonly MenuNavFactory $navs,
        private readonly MenuEntriesFactory $entryViews,
        private readonly OwnStylesInterface $ownStyles,
        private readonly WrittenMenuInterface $menu,
        private readonly string $idSuffix = '',
        private readonly string $submenusUrl = '',
        private readonly string $submenusKey = '',
        private readonly bool $linksStylesheet = false,
        private readonly bool $inHeader = false,
        private readonly int $customerGroupId = GroupInterface::NOT_LOGGED_IN_ID,
        private readonly bool $preview = false
    ) {
    }

    /**
     * Get what the menu's `nav` is printed from
     *
     * @return MenuNav
     */
    public function nav(): MenuNav
    {
        return $this->nav ??= $this->navs->create(['printed' => $this->printed(), 'preview' => $this->preview]);
    }

    /**
     * Get what an entry of the bar, and of any list inside a submenu, is printed from
     *
     * @return MenuEntries
     */
    public function entries(): MenuEntries
    {
        return $this->entries ??= $this->entryViews->create(['printed' => $this->printed()]);
    }

    /**
     * The facts of this print, found once
     *
     * @return PrintedMenu
     */
    private function printed(): PrintedMenu
    {
        return $this->printed ??= $this->prints->create([
            'ownStyles' => $this->ownStyles,
            'menu' => $this->menu,
            'idSuffix' => $this->idSuffix,
            'submenusUrl' => $this->submenusUrl,
            'submenusKey' => $this->submenusKey,
            'linksStylesheet' => $this->linksStylesheet,
            'inHeader' => $this->inHeader,
            'customerGroupId' => $this->customerGroupId,
        ]);
    }
}
