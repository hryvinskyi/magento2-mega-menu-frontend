<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PanelShop as Shop;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PrintedNav;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * A menu published in the header of a store view takes the place of the theme's own top menu on its pages; the
 * theme's menu block is left out of the layout, so its category tree is never loaded. On a phone the foot of its drawer
 * stands under its list, and its bottom bar outside the header
 */
#[AppArea('frontend'), DbIsolation(true)]
class HeaderPlacementTest extends AbstractController
{
    private const THEMES_MENU = 'catalog.topnav';
    private const BOTTOM_BAR = '//nav[@data-mm-bottom]';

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

    public function testTheFootOfTheDrawerStandsUnderTheListAndTheBottomBarOutsideTheHeader(): void
    {
        Menus::inHeader('Placement phone', [Menus::item('i_sale', 'Sale')], ['bottomBar' => true]);

        $this->dispatch('/');

        $page = $this->page();
        self::assertSame(
            [
                'the foot, after the menu in its section' => 1.0,
                'it leads a visitor' => ['Sign in', true],
                'the bottom bar' => 1.0,
                'it names the list of the menu' => $page->evaluate('string(//nav[@data-mm]/ul/@id)'),
                'inside the header or its sections' => 0.0,
            ],
            [
                'the foot, after the menu in its section' => $page->evaluate(
                    'count(//nav[@data-mm]/following-sibling::div[' . PrintedNav::hasClass('mm__foot') . '])'
                ),
                'it leads a visitor' => $this->account($page, 'customer/account/login'),
                'the bottom bar' => $page->evaluate('count(' . self::BOTTOM_BAR . ')'),
                'it names the list of the menu' => $page->evaluate('string(' . self::BOTTOM_BAR . '/@data-mm-bottom)'),
                'inside the header or its sections' => $page->evaluate(
                    'count(' . self::BOTTOM_BAR . '[ancestor::header or ancestor::*['
                        . PrintedNav::hasClass('nav-sections') . ']])'
                ),
            ]
        );
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testTheFootOfTheDrawerLeadsACustomerWhoIsSignedInToTheAccount(): void
    {
        Menus::inHeader('Placement signed in', [Menus::item('i_sale', 'Sale')]);
        $session = Menus::get(CustomerSession::class);
        $session->loginById(Shop::id('customer'));

        try {
            $this->dispatch('/');
            self::assertSame(['Account', true], $this->account($this->page(), 'customer/account'));
        } finally {
            $session->logout();
        }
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
        return str_contains($this->body(), 'data-mm=') || str_contains($this->body(), 'mm__foot');
    }

    /**
     * What the first line of the drawer's foot says, and whether it leads to an address
     *
     * @param \DOMXPath $page
     * @param string $path
     * @return array{string, bool}
     */
    private function account(\DOMXPath $page, string $path): array
    {
        $links = $page->query('//div[' . PrintedNav::hasClass('mm__foot') . ']/a');
        $link = $links === false ? null : $links->item(0);

        return $link instanceof \DOMElement
            ? [trim($link->textContent), str_contains($link->getAttribute('href'), '/' . $path . '/')]
            : ['', false];
    }

    private function page(): \DOMXPath
    {
        $document = new \DOMDocument();
        $document->loadHTML($this->body(), LIBXML_NOERROR | LIBXML_NOWARNING);

        return new \DOMXPath($document);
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
