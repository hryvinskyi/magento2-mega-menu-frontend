<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;

/**
 * The breakpoint from which a menu is a bar rather than a list in a drawer
 *
 * The menu's Design may name a breakpoint per breakpoint set; the one named for the set of the store view's theme
 * family wins, otherwise the family's own. A breakpoint the family does not have is not used, so a menu saved for a
 * theme that has since changed falls back to the family's. Without a family no breakpoint is named: the script that
 * reads the width keeps its own default, and the styles, which are the family's, are not printed.
 */
class BarWidth
{
    /**
     * Get the width in pixels from which the menu is a bar
     *
     * @param MenuDesignInterface $design
     * @param ThemeFamilyInterface|null $family The store view's theme family; null when it has none
     * @return int|null Null when no width is named
     */
    public function of(MenuDesignInterface $design, ?ThemeFamilyInterface $family): ?int
    {
        $name = $this->nameOf($design, $family);

        return $name === null || $family === null ? null : $family->getBreakpoints()[$name];
    }

    /**
     * Get the name of the breakpoint from which the menu is a bar, one of the family's
     *
     * @param MenuDesignInterface $design
     * @param ThemeFamilyInterface|null $family The store view's theme family; null when it has none
     * @return string|null Null when no breakpoint of the family is named
     */
    public function nameOf(MenuDesignInterface $design, ?ThemeFamilyInterface $family): ?string
    {
        if ($family === null) {
            return null;
        }
        $breakpoints = $family->getBreakpoints();
        foreach ([$design->getBarFrom($family->getCode()), $family->getBarFrom()] as $name) {
            if (isset($breakpoints[$name])) {
                return $name;
            }
        }

        return null;
    }
}
