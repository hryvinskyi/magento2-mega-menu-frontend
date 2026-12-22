<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles;

/**
 * Turns the own design of one kind of part into the rules of the menu's own stylesheet
 *
 * Each rule's selector starts with the part's own selector and reaches only into what the part itself prints, so a
 * rule never reaches a part inside it. A value outside the set its field allows is never printed.
 *
 * @phpstan-type Values array<string, int|bool|string|array<string, int|bool|string>>
 * @phpstan-type Place array{ink: string, bar: bool, panel: bool, highlighted: bool, light: bool, kind: string}
 */
interface PartStylesInterface
{
    /**
     * Get the rules of a part's own design
     *
     * @param string $part The part's own selector, scoped to its menu
     * @param Values $values The values of the part's own design
     * @param Place $place Where the part stands: the theme's ink, whether it is an item of the bar, whether it opens
     *                     a panel from the bar, whether it is highlighted, whether the text behind it is light, and
     *                     the kind of a block; '' for any other part
     * @return list<string> Each a whole rule; empty when the design prints nothing
     */
    public function rulesOf(string $part, array $values, array $place): array;
}
