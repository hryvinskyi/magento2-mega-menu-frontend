<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * A menu published in the header of a store view takes the place of the theme's own top menu on its pages; the
 * theme's menu block is left out of the layout, so its category tree is never loaded
 */
#[AppArea('frontend'), DbIsolation(true)]
class HeaderPlacementTest extends AbstractController
{
    private const THEMES_MENU = 'catalog.topnav';

    public function testAPublishedHeaderMenuTakesTheThemesPlaceAndTheThemesMenuIsNotBuilt(): void
    {
        $menu = Menus::inHeader('Placement header', [Menus::item('i_sale', 'Sale')]);

        $this->dispatch('/');

        self::assertSame(
            ['our menu' => true, "the theme's menu" => false],
            [
                'our menu' => str_contains($this->body(), 'data-mm="' . $menu->getCode() . '"'),
                "the theme's menu" => $this->themesMenuIsInTheLayout(),
            ]
        );
    }

    public function testWithoutAMenuInTheHeaderTheThemesMenuIsRenderedAsBefore(): void
    {
        $this->dispatch('/');

        self::assertSame(
            ['our menu' => false, "the theme's menu" => true],
            ['our menu' => $this->printsOurMenu(), "the theme's menu" => $this->themesMenuIsInTheLayout()]
        );
    }

    #[Config(MenuSwitchInterface::XML_PATH_ENABLED, 0, 'store', 'default')]
    public function testWithTheModuleSwitchedOffForTheStoreViewTheThemesMenuIsRenderedAsBefore(): void
    {
        Menus::inHeader('Placement switched off', [Menus::item('i_sale', 'Sale')]);

        $this->dispatch('/');

        self::assertSame(
            ['our menu' => false, "the theme's menu" => true],
            ['our menu' => $this->printsOurMenu(), "the theme's menu" => $this->themesMenuIsInTheLayout()]
        );
    }

    public function testATitleTypedWithMarkupArrivesInTheBarAsText(): void
    {
        Menus::inHeader('Placement markup', [Menus::item('i_bags', '<b>Bags</b>')]);

        $this->dispatch('/');

        self::assertSame(
            ['as text' => true, 'as markup' => false],
            [
                'as text' => str_contains($this->body(), '&lt;b&gt;Bags&lt;/b&gt;'),
                'as markup' => str_contains($this->body(), '<b>Bags</b>'),
            ]
        );
    }

    private function printsOurMenu(): bool
    {
        return str_contains($this->body(), '<nav class="mm"');
    }

    private function themesMenuIsInTheLayout(): bool
    {
        return Menus::get(LayoutInterface::class)->getBlock(self::THEMES_MENU) !== false;
    }

    private function body(): string
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);

        return (string)$response->getBody();
    }
}
