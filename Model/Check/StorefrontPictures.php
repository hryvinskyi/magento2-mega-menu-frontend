<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Check;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStylesInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PrintedMenuFactory;
use Hryvinskyi\MegaMenuFrontend\ViewModel\BlockPartsFactory;

/**
 * The pictures of a menu's panels, from what the storefront prints a menu with: the same renderers, the same
 * products read once for the menu, the same product image, and the same choice of when pictures load
 *
 * No template is printed for it, and no picture is made: a renderer names the address of a resized copy whether the
 * file is there or not.
 */
class StorefrontPictures implements PrintedPicturesInterface
{
    /**
     * @param StorefrontSetting $storefront
     * @param PrintedMenuFactory $prints
     * @param BlockPartsFactory $views
     * @param OwnStylesInterface $ownStyles
     * @param PanelPictures $pictures
     */
    public function __construct(
        private readonly StorefrontSetting $storefront,
        private readonly PrintedMenuFactory $prints,
        private readonly BlockPartsFactory $views,
        private readonly OwnStylesInterface $ownStyles,
        private readonly PanelPictures $pictures
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws \Exception When the products of a block cannot be read
     */
    public function of(WrittenMenuInterface $menu): array
    {
        $panels = [];
        $this->storefront->within($menu->getHead()->getStoreId(), function () use ($menu, &$panels): void {
            $printed = $this->prints->create(['ownStyles' => $this->ownStyles, 'menu' => $menu]);
            $view = $this->views->create(['printed' => $printed]);
            foreach ($menu->getEntries() as $entry) {
                $submenu = $entry->getSubmenu();
                if ($submenu !== null) {
                    $panels[] = [
                        'partId' => $entry->getPartId(),
                        'submenu' => $submenu,
                        'waits' => $printed->picturesWait(),
                    ] + $this->pictures->of($submenu, $view);
                }
            }
        });

        return $panels;
    }
}
