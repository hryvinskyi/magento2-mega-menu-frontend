<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

/**
 * The ids of a printed menu's elements
 *
 * They are built from the menu's identifier and an entry's key, both unique in their scope, so one print of a
 * menu holds no id twice. The same menu can be printed twice on a page — in the header and again where a layout
 * block or a widget names it — and a page is rendered in pieces (a block cached apart, a fragment fetched in a
 * request of its own), so no print can know what the page printed before it. The suffix therefore needs no such
 * memory: the header's print has none, a print placed by hand takes one from its block's name, which the layout
 * keeps unique on the page.
 */
class ElementIds
{
    private const PREFIX = 'mm-';
    private const SUFFIX_SEPARATOR = '--';
    private const NOT_IN_AN_ID = '/[^A-Za-z0-9_-]+/';

    /**
     * Get the suffix of the ids of one print of a menu
     *
     * @param string $menuCode The identifier a print placed by hand names; '' for the header's print
     * @param string $blockName The name of the block that prints it
     * @return string '' for none
     */
    public function suffix(string $menuCode, string $blockName): string
    {
        $printName = $this->printName($menuCode, $blockName);

        return $printName === '' ? '' : self::SUFFIX_SEPARATOR . $printName;
    }

    /**
     * Get the name the ids of one print of a menu carry in their suffix
     *
     * @param string $menuCode The identifier a print placed by hand names; '' for the header's print
     * @param string $blockName The name of the block that prints it
     * @return string '' for none; otherwise letters, digits, `_` and `-`
     */
    public function printName(string $menuCode, string $blockName): string
    {
        return $menuCode === '' || $blockName === '' ? '' : (string)preg_replace(self::NOT_IN_AN_ID, '-', $blockName);
    }

    /**
     * Get the id of the bar
     *
     * @param string $menuCode
     * @param string $suffix
     * @return string
     */
    public function bar(string $menuCode, string $suffix): string
    {
        return self::PREFIX . $menuCode . $suffix . '-bar';
    }

    /**
     * Get the id of the bottom bar
     *
     * @param string $menuCode
     * @param string $suffix
     * @return string
     */
    public function bottomBar(string $menuCode, string $suffix): string
    {
        return self::PREFIX . $menuCode . $suffix . '-bottom';
    }

    /**
     * Get the id of the panel an entry's control opens
     *
     * @param string $menuCode
     * @param string $suffix
     * @param string $entryKey
     * @return string
     */
    public function panel(string $menuCode, string $suffix, string $entryKey): string
    {
        return self::PREFIX . $menuCode . $suffix . '-p-' . $entryKey;
    }

    /**
     * Get the id of a tab of a tabbed submenu
     *
     * @param string $menuCode
     * @param string $suffix
     * @param string $tabKey
     * @return string
     */
    public function tab(string $menuCode, string $suffix, string $tabKey): string
    {
        return self::PREFIX . $menuCode . $suffix . '-t-' . $tabKey;
    }

    /**
     * Get the id of the panel a tab shows
     *
     * @param string $menuCode
     * @param string $suffix
     * @param string $tabKey
     * @return string
     */
    public function tabPanel(string $menuCode, string $suffix, string $tabKey): string
    {
        return self::PREFIX . $menuCode . $suffix . '-tp-' . $tabKey;
    }

    /**
     * Get the name of a block of a panel within the page, which the ids of what the block prints end with
     *
     * @param string $menuCode
     * @param string $suffix
     * @param string $blockKey
     * @return string
     */
    public function block(string $menuCode, string $suffix, string $blockKey): string
    {
        return self::PREFIX . $menuCode . $suffix . '-b-' . $blockKey;
    }
}
