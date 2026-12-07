<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuLoadingInterface;

/**
 * Whether the pictures of a menu's panels wait until their panel first opens
 *
 * The menu's own choice wins; a menu without one follows the store view's setting. A picture that waits is marked
 * for lazy loading: a closed panel takes no part in layout, so the browser requests none of its pictures until it
 * opens.
 */
class PictureLoading
{
    /**
     * @param MenuLoadingInterface $config
     */
    public function __construct(
        private readonly MenuLoadingInterface $config
    ) {
    }

    /**
     * Get when a menu's pictures load: the menu's own choice, else the store view's setting
     *
     * @param WrittenHeadInterface $head
     * @return string MenuDesignInterface::PICTURES_OPEN or MenuDesignInterface::PICTURES_PAGE
     */
    public function choiceOf(WrittenHeadInterface $head): string
    {
        return $head->getPictures() !== '' ? $head->getPictures() : $this->config->getPictures($head->getStoreId());
    }

    /**
     * Whether a menu's pictures wait until their panel first opens
     *
     * @param WrittenHeadInterface $head
     * @return bool
     */
    public function isLazy(WrittenHeadInterface $head): bool
    {
        return $this->choiceOf($head) === MenuDesignInterface::PICTURES_OPEN;
    }
}
