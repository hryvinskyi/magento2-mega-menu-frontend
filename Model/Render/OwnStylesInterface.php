<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;

/**
 * How a print of a menu brings the menu's own styles: the tag printed before its `nav`
 */
interface OwnStylesInterface
{
    /**
     * Get the tag that brings a menu's own styles
     *
     * @param WrittenMenuInterface $menu The menu printed
     * @param ThemeFamilyInterface|null $family The store view's theme family; null when it has none
     * @return string '' when the menu has nothing of its own to style
     */
    public function tagOf(WrittenMenuInterface $menu, ?ThemeFamilyInterface $family): string;
}
