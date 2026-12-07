<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\ViewModel\Block;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;

/**
 * A category group printed as a list of links, or as tiles each holding its category's picture
 */
class CategoryGroupRenderer extends TemplateBlockRenderer
{
    private const SHOW = 'show';
    private const TILES = 'tiles';
    private const LIST_OF_LINKS = 'mm__links';
    private const LIST_OF_TILES = 'mm__tiles';

    /**
     * Get the classes of the list of the group's categories: tiles when the group is shown as tiles
     *
     * @param WrittenBlockInterface $part
     * @return string
     */
    public function getListClasses(WrittenBlockInterface $part): string
    {
        return ($part->getValues()[self::SHOW] ?? '') === self::TILES ? self::LIST_OF_TILES : self::LIST_OF_LINKS;
    }
}
