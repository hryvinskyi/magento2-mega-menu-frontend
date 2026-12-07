<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuFrontend\Api\FamilyPresentationInterface;

/**
 * What each theme family brings for the menu, found by the family's code
 *
 * A module adds a family's presentation with an item of the `presentations` argument whose name is the family's
 * code. A family without one gets the menu's own button and drawer and no stylesheet of its own.
 *
 * @api
 */
class FamilyPresentations
{
    /**
     * @param array<string,FamilyPresentationInterface> $presentations Family code → its presentation
     */
    public function __construct(
        private readonly array $presentations = []
    ) {
    }

    /**
     * Get the presentation of a theme family
     *
     * @param string $family The family's code
     * @return FamilyPresentationInterface|null Null when the family brings none
     */
    public function ofFamily(string $family): ?FamilyPresentationInterface
    {
        return $this->presentations[$family] ?? null;
    }
}
