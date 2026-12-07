<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuScriptInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ScriptAdaptersInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Hryvinskyi\MegaMenuFrontend\Block\Menu;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PrintedNav;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\TrialAdapter;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The theme family and the script adapter this module registers, as the engine's registries answer them for a store
 * view of the shop, whose theme is built on the platform's own front-end library; and the attributes an adapter asks
 * for on the menu's `nav`
 */
#[AppArea('frontend'), DbIsolation(true)]
class ThemeFamilyAndAdapterTest extends TestCase
{
    public function testAStoreViewOfTheShopIsOfTheStandardFamilyAndItsMenuIsStartedByTheRequireJsAdapter(): void
    {
        $family = Menus::get(ThemeFamiliesInterface::class)->ofStore(Menus::STORE_VIEW);

        self::assertSame(
            [
                'family' => 'standard',
                'breakpoints' => ['xs' => 480, 's' => 640, 'm' => 768, 'l' => 1024, 'xl' => 1440],
                'bar from' => 'm',
                'adapter, under "what the theme uses"' => 'requirejs',
            ],
            [
                'family' => $family?->getCode(),
                'breakpoints' => $family?->getBreakpoints(),
                'bar from' => $family?->getBarFrom(),
                'adapter, under "what the theme uses"' => $this->adapterCode(),
            ]
        );
    }

    #[Config(MenuScriptInterface::XML_PATH_ADAPTER, 'none', 'store', 'default')]
    public function testUnderTheSettingNoneTheStoreViewsAdapterIsNone(): void
    {
        self::assertSame('none', $this->adapterCode());
    }

    #[AppIsolation(true), Config(MenuScriptInterface::XML_PATH_ADAPTER, TrialAdapter::CODE, 'store', 'default')]
    public function testTheNavCarriesTheAttributeItsAdapterAsksForWithItsValueEscapedAndNoneOfTheMenusOwn(): void
    {
        $value = '{ open: false, label: "<b>Bags</b> & \'more\'" }';
        TrialAdapter::install(['x-data' => $value, 'class' => 'theirs']);
        Menus::inHeader('Adapter attributes', [Menus::item('i_sale', 'Sale')]);

        Menus::newRequest();
        $block = Menus::get(LayoutInterface::class)->createBlock(Menu::class);
        self::assertInstanceOf(Menu::class, $block);
        $html = $block->toHtml();

        self::assertSame(
            ['x-data' => $value, 'a class of the adapter' => false],
            [
                'x-data' => PrintedNav::of($html)->nav()->getAttribute('x-data'),
                'a class of the adapter' => str_contains($html, 'theirs'),
            ]
        );
    }

    /**
     * The code of the store view's script adapter
     *
     * @return string|null
     */
    private function adapterCode(): ?string
    {
        return Menus::get(ScriptAdaptersInterface::class)->ofStore(Menus::STORE_VIEW)?->getCode();
    }
}
