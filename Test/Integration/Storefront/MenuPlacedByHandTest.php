<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuFrontend\Block\Menu;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PrintedNav;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\Cms\Model\Template\FilterProvider;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * A menu placed by hand is printed where a layout block or a widget names its identifier, and the theme's own menu
 * stays where it is
 */
#[AppArea('frontend'), DbIsolation(true)]
class MenuPlacedByHandTest extends AbstractController
{
    public function testALayoutBlockThatNamesAMenuPrintsItAndTheThemesMenuStays(): void
    {
        $menu = Menus::byHand('Service links', [Menus::item('i_contact', 'Contact us')]);
        $this->dispatch('/');
        $layout = Menus::get(LayoutInterface::class);

        $block = $layout->createBlock(Menu::class, 'service.links', ['data' => ['menu_code' => $menu->getCode()]]);

        self::assertSame(
            ['the menu named' => true, "the theme's menu" => true],
            [
                'the menu named' => str_contains($block->toHtml(), 'data-mm="' . $menu->getCode() . '"'),
                "the theme's menu" => $layout->getBlock('catalog.topnav') !== false,
            ]
        );
    }

    public function testAMenuPlacedByHandPrintsItsBottomBarWithIt(): void
    {
        $menu = Menus::byHand('Service bottom', [Menus::item('i_contact', 'Contact us')], ['bottomBar' => true]);

        $html = $this->filtered($menu->getCode());

        self::assertSame(
            PrintedNav::of($html)->one('./ul')->getAttribute('id'),
            PrintedNav::bottomBarOf($html)->nav()->getAttribute('data-mm-bottom')
        );
    }

    public function testAWidgetInContentThatNamesAMenuPrintsIt(): void
    {
        $menu = Menus::byHand('Widget links', [Menus::item('i_contact', 'Contact us')]);

        $html = $this->filtered($menu->getCode());

        self::assertSame(
            [true, true],
            [str_contains($html, 'data-mm="' . $menu->getCode() . '"'), str_contains($html, 'Contact us')]
        );
    }

    #[Config(MenuSwitchInterface::XML_PATH_ENABLED, 0, 'store', 'default')]
    public function testAMenuPlacedByHandPrintsNothingInAStoreViewWhereTheModuleIsSwitchedOff(): void
    {
        $menu = Menus::byHand('Switched off links', [Menus::item('i_contact', 'Contact us')]);

        self::assertSame('<p></p>', $this->filtered($menu->getCode()));
    }

    /**
     * Content holding the widget's directive, passed through the filter a CMS page goes through
     */
    private function filtered(string $code): string
    {
        $directive = sprintf('{{widget type="%s" menu_code="%s"}}', Menu::class, $code);

        return Menus::get(FilterProvider::class)->getPageFilter()->filter('<p>' . $directive . '</p>');
    }
}
