<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;

/**
 * The classes an entry of a printed menu and its link carry
 *
 * An entry is hidden on a screen through `mm-hide-<breakpoint>`, read only from the breakpoint set of the store
 * view's theme family: the screens a menu keeps for another set name breakpoints this theme does not have.
 */
class EntryClasses
{
    private const ITEM = 'mm__item';
    private const HIGHLIGHTED = 'mm__item--hl';
    private const HIDDEN_ON = 'mm-hide-';
    private const LINK = 'mm__link';
    private const EXTERNAL = 'mm__link--ext';

    /**
     * Get the classes of an entry's item
     *
     * @param WrittenEntryInterface $entry
     * @param string|null $breakpointSet The breakpoint set of the store view's theme family; null when it has none
     * @return string
     */
    public function ofItem(WrittenEntryInterface $entry, ?string $breakpointSet): string
    {
        $classes = [self::ITEM];
        if ($entry->isHighlighted()) {
            $classes[] = self::HIGHLIGHTED;
        }
        $hidden = $breakpointSet === null ? [] : ($entry->getHidden()[$breakpointSet] ?? []);
        foreach ($hidden as $breakpoint) {
            $classes[] = self::HIDDEN_ON . $breakpoint;
        }

        return implode(' ', $classes);
    }

    /**
     * Get the classes of a link of the bar or of a dropdown: one that leads outside the shop is marked
     *
     * @param WrittenLinkInterface $link
     * @return string
     */
    public function ofLink(WrittenLinkInterface $link): string
    {
        return $link->isExternal() ? self::LINK . ' ' . self::EXTERNAL : self::LINK;
    }
}
