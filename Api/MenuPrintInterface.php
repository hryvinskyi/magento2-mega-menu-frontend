<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Api;

use Hryvinskyi\MegaMenuFrontend\ViewModel\MenuEntries;
use Hryvinskyi\MegaMenuFrontend\ViewModel\MenuNav;

/**
 * What one print of a menu's `nav` is written from
 *
 * The template that writes a menu's navigation asks nothing else of the block it is rendered by, so a menu read
 * from a store view's published document and a menu read from a draft are printed by the same template.
 *
 * @api
 */
interface MenuPrintInterface
{
    /**
     * Get what the menu's `nav` is printed from
     *
     * @return MenuNav|null Null when nothing is printed
     */
    public function getNav(): ?MenuNav;

    /**
     * Get what each entry of the bar is printed from
     *
     * @return MenuEntries|null Null when nothing is printed
     */
    public function getEntries(): ?MenuEntries;
}
