<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Api;

/**
 * What a theme family brings for the menu
 *
 * Implementations fill a pool whose item names are the families' codes. The styles are the menu's style sheets for
 * the family's table of breakpoints, as the storefront module's style tool writes them: one small critical style per
 * breakpoint the bar may start at, printed inline before the menu, and one full stylesheet for every menu of the
 * family, linked where it holds back no paint.
 *
 * @api
 */
interface FamilyPresentationInterface
{
    /**
     * Whether the theme has its own button and drawer, so that the menu prints none
     *
     * @return bool
     */
    public function ownsDrawer(): bool;

    /**
     * Get the style the first paint needs, for a bar that starts at a breakpoint
     *
     * @param string $barFrom A breakpoint name of the family
     * @return string The asset id; '' for none
     */
    public function getCriticalStyle(string $barFrom): string;

    /**
     * Get the full stylesheet, the same for every menu of the family whatever breakpoint its bar starts at
     *
     * @return string The asset id; '' for none
     */
    public function getStylesheet(): string;
}
