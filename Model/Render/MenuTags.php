<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;

/**
 * The cache tags a printed menu carries
 *
 * The bar's tag and the store view's header tag always: the header tag is on the menu itself, not only on the
 * page, so that a fragment kept apart from its pages goes with a change of settings or of place as the pages do.
 * The submenus' tag and the tags the menu's blocks report only when the submenus are printed with the bar.
 */
class MenuTags
{
    /**
     * @param MenuCacheTagsInterface $tags
     */
    public function __construct(
        private readonly MenuCacheTagsInterface $tags
    ) {
    }

    /**
     * Get the tags of a printed menu
     *
     * @param WrittenHeadInterface $head
     * @param bool $submenusWithPage Whether the submenus are printed with the bar
     * @return list<string>
     */
    public function of(WrittenHeadInterface $head, bool $submenusWithPage): array
    {
        $bar = [$this->tags->ofMenu($head->getMenuId()), $this->tags->ofHeader($head->getStoreId())];
        if (!$submenusWithPage) {
            return $bar;
        }

        return [...$bar, $this->tags->ofSubmenus($head->getMenuId()), ...$head->getCacheTags()];
    }
}
