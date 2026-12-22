<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuFrontend\Block\Menu;
use Magento\Framework\View\LayoutFactory;
use PHPUnit\Framework\Assert;

/**
 * The stylesheet of a menu's own design as a page links it
 */
class LinkedStylesheet
{
    /**
     * Get the address a new page that prints the menu links its own stylesheet by
     *
     * @param MenuInterface $menu
     * @return string
     */
    public static function addressFor(MenuInterface $menu): string
    {
        PublishedMenus::newRequest();
        $block = PublishedMenus::get(LayoutFactory::class)->create()
            ->createBlock(Menu::class, 'own.styles', ['data' => ['menu_code' => $menu->getCode()]]);
        Assert::assertInstanceOf(Menu::class, $block);
        $links = preg_match('#href="([^"]*mega_menu/styles[^"]*)"#', $block->toHtml(), $link);
        Assert::assertSame(1, $links, 'The menu links no stylesheet of its own.');

        return html_entity_decode($link[1], ENT_QUOTES | ENT_HTML5);
    }
}
