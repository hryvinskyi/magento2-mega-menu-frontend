<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;

/**
 * The classes of a panel's columns and blocks on the twelve-column grid
 *
 * A column is `mm-w-<n>` wide, `mm-w-<breakpoint>-<n>` from each breakpoint it has a width for, and
 * `mm-hide-<breakpoint>` on each screen it is not shown on. Widths and screens are read only from the breakpoint
 * set of the store view's theme family: those a menu keeps for another set name breakpoints this theme does not
 * have, and with no family only the base width is printed.
 */
class PanelClasses
{
    private const COLUMN = 'mm__col';
    private const WIDTH = 'mm-w-';
    private const BLOCK = 'mm__block';
    private const BLOCK_KIND = 'mm__block--';
    private const HIDDEN_ON = 'mm-hide-';

    /**
     * Get the classes of a column
     *
     * @param WrittenColumnInterface $column
     * @param string|null $breakpointSet The breakpoint set of the store view's theme family; null when it has none
     * @return string
     */
    public function ofColumn(WrittenColumnInterface $column, ?string $breakpointSet): string
    {
        $classes = [self::COLUMN, self::WIDTH . $column->getWidth()];
        $widths = $breakpointSet === null ? [] : ($column->getWidths()[$breakpointSet] ?? []);
        foreach ($widths as $breakpoint => $width) {
            $classes[] = self::WIDTH . $breakpoint . '-' . $width;
        }

        return implode(' ', [...$classes, ...$this->hidden($column->getHidden(), $breakpointSet)]);
    }

    /**
     * Get the classes of a block
     *
     * @param WrittenBlockInterface $block
     * @param string|null $breakpointSet The breakpoint set of the store view's theme family; null when it has none
     * @return string
     */
    public function ofBlock(WrittenBlockInterface $block, ?string $breakpointSet): string
    {
        return implode(' ', [
            self::BLOCK,
            self::BLOCK_KIND . $block->getKind(),
            ...$this->hidden($block->getHidden(), $breakpointSet),
        ]);
    }

    /**
     * The classes of the screens of the breakpoint set a part is not shown on
     *
     * @param array<string,list<string>> $hidden Breakpoint set → breakpoint names
     * @param string|null $breakpointSet
     * @return list<string>
     */
    private function hidden(array $hidden, ?string $breakpointSet): array
    {
        $screens = $breakpointSet === null ? [] : ($hidden[$breakpointSet] ?? []);

        return array_map(static fn (string $breakpoint): string => self::HIDDEN_ON . $breakpoint, $screens);
    }
}
