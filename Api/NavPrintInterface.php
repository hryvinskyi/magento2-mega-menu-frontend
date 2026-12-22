<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Api;

use Hryvinskyi\MegaMenuFrontend\ViewModel\MenuNav;

/**
 * What a part of a menu that stands apart from its `nav` is written from, such as its bottom bar
 *
 * @api
 */
interface NavPrintInterface
{
    /**
     * Get what the menu's `nav` is printed from
     *
     * @return MenuNav|null Null when nothing is printed
     */
    public function getNav(): ?MenuNav;
}
