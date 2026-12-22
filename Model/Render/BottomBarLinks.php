<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuFrontend\Api\BottomBarLinkInterface;

/**
 * The links of the bottom bar, in the order of the pool's items
 *
 * A module adds a link with an item of the `links` argument.
 *
 * @api
 */
class BottomBarLinks
{
    /**
     * @param array<array-key,BottomBarLinkInterface> $links
     */
    public function __construct(
        private readonly array $links = []
    ) {
    }

    /**
     * Get the links of the bar
     *
     * @return list<BottomBarLinkInterface>
     */
    public function all(): array
    {
        return array_values($this->links);
    }
}
