<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\ViewModel\Block;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuFrontend\Api\BlockViewInterface;
use Hryvinskyi\MegaMenuFrontend\Api\PicturedBlockInterface;

/**
 * A category group printed as a list of links, or as tiles each holding its category's picture
 */
class CategoryGroupRenderer extends TemplateBlockRenderer implements PicturedBlockInterface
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

    /**
     * Get the attributes of the picture a category of the group is printed with, inside its link
     *
     * @param WrittenEntryInterface $entry
     * @param BlockViewInterface $view
     * @return array<string, string> Attribute name → value, not yet escaped; empty for a category without a picture,
     *                               and for one that leads nowhere
     */
    public function getPicture(WrittenEntryInterface $entry, BlockViewInterface $view): array
    {
        $picture = $entry->getPicture();

        return $picture === null || $entry->getLink() === null ? [] : $view->getPicture($picture);
    }

    /**
     * @inheritDoc
     */
    public function getPictures(WrittenBlockInterface $part, BlockViewInterface $view): array
    {
        $pictures = [];
        foreach ($part->getEntries() as $entry) {
            $picture = $this->getPicture($entry, $view);
            if ($picture !== []) {
                $pictures[] = $picture;
            }
        }

        return $pictures;
    }
}
