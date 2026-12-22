<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Api;

/**
 * One link of the bottom bar: the short row of links printed at the foot of a phone screen
 *
 * Implementations fill the pool `BottomBarLinks`, which prints them in the order its items are given. The bar is kept
 * by a page cache for every visitor, so a link holds nothing that depends on who is looking.
 *
 * @api
 */
interface BottomBarLinkInterface
{
    /**
     * Get the code that names the link in the markup
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Get the text the link shows and a screen reader reads
     *
     * @return string Translated
     */
    public function getLabel(): string;

    /**
     * Get the name of the drawing that stands before the label
     *
     * @return string A name `PartIconDrawings` maps to a drawing
     */
    public function getIcon(): string;

    /**
     * Get the address the link leads to
     *
     * @param int $storeId The store view the menu is printed for
     * @return string '' for a link that leads nowhere because it opens the menu's drawer
     */
    public function getUrl(int $storeId): string;

    /**
     * Whether the link is a button that opens and closes the menu's drawer instead of leading to a page
     *
     * @return bool
     */
    public function opensDrawer(): bool;

    /**
     * Whether the link opens the search field of the page it stands on, when the page has one
     *
     * @return bool Its address is where it leads without a script, and on a page without a search field
     */
    public function opensSearch(): bool;

    /**
     * Whether the link shows how many items the visitor's cart holds
     *
     * @return bool The number is the browser's to put there: the page it stands on is kept for every visitor
     */
    public function showsCartCount(): bool;
}
