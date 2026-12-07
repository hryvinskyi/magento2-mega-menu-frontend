<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Api;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;

/**
 * How one entry of the bar or of a list inside a submenu is printed
 *
 * The template of a kind of submenu that holds entries receives one as `$entries` and prints each entry of the
 * submenu with it, so an entry of a list carries the same item, control and panel as an entry of the bar, and a
 * submenu inside a submenu is printed to any depth.
 *
 * @api
 */
interface EntryListInterface
{
    /**
     * Print one entry: its item, its link or title, the control of its submenu and the submenu's panel
     *
     * @param WrittenEntryInterface $entry
     * @return string
     */
    public function render(WrittenEntryInterface $entry): string;
}
