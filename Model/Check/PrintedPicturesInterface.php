<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Check;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;

/**
 * The pictures the storefront prints in the panels of a menu, and when a browser asks for them
 *
 * @phpstan-type PictureShape array<string, string>
 * @phpstan-type PanelPicturesShape array{
 *     partId: string,
 *     submenu: WrittenSubmenuInterface,
 *     waits: bool,
 *     shared: list<PictureShape>,
 *     tabs: list<list<PictureShape>>
 * }
 */
interface PrintedPicturesInterface
{
    /**
     * Get the pictures of each panel of a menu, as its store view prints them
     *
     * @param WrittenMenuInterface $menu
     * @return list<PanelPicturesShape> In the order of the bar. `partId`: the part whose panel it is; `waits`: whether
     *     a picture is asked for once it can be seen, rather than with the page; `shared`: the pictures seen whichever
     *     tab is open; `tabs`: those of each tab. A picture is the attributes it is printed with, by name
     */
    public function of(WrittenMenuInterface $menu): array;
}
