<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Check;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;

/**
 * The markup the storefront prints for each entry of a written menu's bar
 */
interface EntryMarkupInterface
{
    /**
     * Get the markup of each entry of the bar, as the storefront of the menu's store view prints it
     *
     * @param WrittenMenuInterface $menu
     * @return array<string, string> The markup of each entry indexed by its written entry key
     */
    public function of(WrittenMenuInterface $menu): array;
}
