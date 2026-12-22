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
use Hryvinskyi\MegaMenuFrontend\Model\Render\PrintedViewsFactory;

/**
 * The markup of each entry of the bar, printed through the storefront's own entry template
 *
 * The entries are printed in the design of the menu's store view, as its storefront prints them, whatever area
 * asks: the template a theme puts in place of the module's is the one read. The markup is read and never served,
 * so each entry's panel is printed empty, as for a page that asks for its submenus apart, and no block of a
 * submenu is rendered for it.
 */
class StorefrontEntryMarkup implements EntryMarkupInterface
{
    /**
     * Stands for the address a page asks its submenus from: any address prints the panels empty
     */
    private const SUBMENUS_ASKED_APART = '#';

    /**
     * @param StorefrontSetting $storefront
     * @param PrintedViewsFactory $viewsFactory
     * @param OwnStylesInterface $ownStyles
     */
    public function __construct(
        private readonly StorefrontSetting $storefront,
        private readonly PrintedViewsFactory $viewsFactory,
        private readonly OwnStylesInterface $ownStyles
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws \Exception When the storefront's template cannot be printed
     */
    public function of(WrittenMenuInterface $menu): array
    {
        $markup = [];
        $this->storefront->within($menu->getHead()->getStoreId(), function () use ($menu, &$markup): void {
            $entries = $this->viewsFactory->create([
                'ownStyles' => $this->ownStyles,
                'menu' => $menu,
                'idSuffix' => '',
                'submenusUrl' => self::SUBMENUS_ASKED_APART,
                'submenusKey' => '',
                'linksStylesheet' => false,
            ])->entries();
            foreach ($entries->getEntries() as $entry) {
                $markup[$entry->getKey()] = $entries->render($entry);
            }
        });

        return $markup;
    }
}
