<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

/**
 * How long a menu lives as a fragment of its own under a page cache that includes fragments
 *
 * The header's menu that is the same on every page is one: the page holds an include in its place and carries
 * none of its tags, so a publish rebuilds the fragment and no page. A menu with a rule about the page differs from
 * page to page, and a menu placed by hand may sit anywhere, so each is written into the page.
 */
class FragmentLifetime
{
    private const ONE_DAY = 86400;

    /**
     * Get the lifetime of a menu as a fragment
     *
     * @param bool $inHeader Whether the menu is the header's
     * @param bool $hasPageRules Whether some display rule of the menu asks about the page
     * @return int|null Seconds; null when the menu is written into the page
     */
    public function of(bool $inHeader, bool $hasPageRules): ?int
    {
        return $inHeader && !$hasPageRules ? self::ONE_DAY : null;
    }
}
