<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenDesignInterface;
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
    private const ABOVE = 'mm__link--above';
    private const ALL = 'mm__more';
    private const SAME_AS_HEAD = 'mm__more--same';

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

    /**
     * Get the classes of the "All …" link a block ends with
     *
     * It is marked when the head of its panel is a link to the same page: in the drawer the head stands on the screen
     * above it, and one of the two is enough.
     *
     * @param WrittenLinkInterface $link
     * @param WrittenLinkInterface|null $head The link in the head of the panel; null when it has none
     * @return string
     */
    public function ofAllLink(WrittenLinkInterface $link, ?WrittenLinkInterface $head): string
    {
        return $head?->getUrl() === $link->getUrl() ? self::ALL . ' ' . self::SAME_AS_HEAD : self::ALL;
    }

    /**
     * Get the classes of an entry's title, whether it is a link, a control or text
     *
     * A link that leads outside the shop is marked, and so is a title with its icon or its picture above it rather
     * than before it; above a title with nothing to show there, it is laid out as any other.
     *
     * @param WrittenEntryInterface $entry
     * @param WrittenLinkInterface|null $link The link the title is, when it is one
     * @return string
     */
    public function ofTitle(WrittenEntryInterface $entry, ?WrittenLinkInterface $link): string
    {
        $classes = [self::LINK];
        if ($link !== null && $link->isExternal()) {
            $classes[] = self::EXTERNAL;
        }
        $design = $entry->getDesign();
        if ($design !== null
            && $design->getIconPlace() === WrittenDesignInterface::ICON_ABOVE
            && ($design->getIcon() !== '' || $design->getPicture() !== null)
        ) {
            $classes[] = self::ABOVE;
        }

        return implode(' ', $classes);
    }
}
