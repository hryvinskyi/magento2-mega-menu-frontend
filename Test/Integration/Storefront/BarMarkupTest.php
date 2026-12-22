<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuScriptInterface;
use Hryvinskyi\MegaMenuFrontend\Block\Menu;
use Hryvinskyi\MegaMenuFrontend\Model\Render\SubmenuRenderers;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\NoThemeFamily;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PanelShop as Shop;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PrintedNav;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\TrialFamily;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Framework\App\Cache\Type\Block as BlockCache;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * The bar and its dropdowns as printed from written menus: the controls a visitor and a screen reader use, typed
 * text kept as text, the menu's Design and the store view's theme family in the markup, ids that stay unique, and
 * a part's own design: the menu's own stylesheet linked, and an item's icon or picture beside its title
 */
#[
    AppArea('frontend'),
    DbIsolation(true),
    DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-bar-bags'], as: 'bags'),
]
class BarMarkupTest extends TestCase
{
    private const SHOW_EMPTY_CATEGORIES = 'hryvinskyi_mega_menu/catalog/empty';
    private const BAGS_ADDRESS = 'mm-bar-bags.html';

    protected function setUp(): void
    {
        Menus::get(CacheInterface::class)->clean([BlockCache::CACHE_TAG]);
    }

    protected function tearDown(): void
    {
        Menus::get(CacheInterface::class)->clean([BlockCache::CACHE_TAG]);
        Shop::removePictures();
    }

    #[Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testAnItemWithASubmenuIsALinkToItsCategoryAndAButtonThatNamesThePanelItControls(): void
    {
        Menus::inHeader('Bar bags', [$this->bagsWithTotes()]);

        $nav = $this->printed();
        $item = $nav->item('i_bags');
        $link = $nav->one('./a[' . PrintedNav::hasClass('mm__link') . ']', $item);
        $button = $nav->one('./button[' . PrintedNav::hasClass('mm__toggle') . ']', $item);
        $label = $nav->one('.//*[@data-mm-show and @data-mm-hide]', $button);
        $panel = $nav->byId($button->getAttribute('aria-controls'));

        self::assertSame(
            [
                'submenus open on' => 'hover',
                'the link leads to the category' => true,
                'the button is named' => 'Show Bags submenu',
                'it reads when open' => 'Hide Bags submenu',
                'aria-expanded' => 'false',
                'it controls a panel of the item' => true,
                'elements with a menu role' => [],
            ],
            [
                'submenus open on' => $nav->nav()->getAttribute('data-mm-trigger'),
                'the link leads to the category' => str_ends_with($link->getAttribute('href'), self::BAGS_ADDRESS),
                'the button is named' => trim($button->textContent),
                'it reads when open' => $label->getAttribute('data-mm-hide'),
                'aria-expanded' => $button->getAttribute('aria-expanded'),
                'it controls a panel of the item' => $panel !== null && $panel->hasAttribute('data-mm-panel')
                    && $panel->parentNode === $item,
                'elements with a menu role' => $nav->all('.//*[@role="menu" or @role="menubar" or @role="menuitem"]'),
            ]
        );
    }

    public function testTitlesBadgesAndAddressesTypedWithMarkupArriveAsText(): void
    {
        $title = '<img src=x onerror=alert(1)>';
        $badge = '"><script>alert(1)</script>';
        $address = '/mm-sale?a="b';
        $closing = '</script><script>alert(2)</script>';
        Menus::inHeader('Bar markup', [
            Menus::dropdown(
                Menus::with(Menus::item('i_markup', $title, Menus::toAddress($address)), ['badge' => $badge]),
                [Menus::item('i_inner', 'Inner', Menus::toAddress('/inner'))]
            ),
            Menus::item('i_closing', $closing),
        ]);

        $nav = $this->printed();
        $item = $nav->item('i_markup');
        $link = $nav->one('./a[' . PrintedNav::hasClass('mm__link') . ']', $item);

        self::assertSame(
            [
                'the title as text' => true,
                'the badge as text' => $badge,
                'the address' => true,
                'the screen-reader text' => 'Show ' . $title . ' submenu',
                'the link to its own page' => $title,
                'a title that closes a script, as text' => $closing,
                'images' => 0,
                'scripts' => ['the config'],
                'the config still parses' => true,
            ],
            [
                'the title as text' => str_contains($link->textContent, $title),
                'the badge as text' => $nav->one('.//*[' . PrintedNav::hasClass('mm__badge') . ']', $link)->textContent,
                'the address' => str_ends_with($link->getAttribute('href'), $address),
                'the screen-reader text' => $nav->one('.//*[@data-mm-show]', $item)->getAttribute('data-mm-show'),
                'the link to its own page' => trim(
                    $nav->one('.//a[' . PrintedNav::hasClass('mm__all') . ']', $item)->textContent
                ),
                'a title that closes a script, as text' => trim($nav->item('i_closing')->textContent),
                'images' => count($nav->all('.//img')),
                'scripts' => array_map(
                    static fn (\DOMElement $script): string => $script->hasAttribute('data-mm-config')
                        ? 'the config'
                        : $script->textContent,
                    $nav->all('.//script')
                ),
                'the config still parses' => $nav->config() !== [],
            ]
        );
    }

    public function testALinkOutsideTheShopIsMarkedExternalAndAnItemCarriesItsBadgeAndHighlight(): void
    {
        Menus::inHeader('Bar external', [
            Menus::item('i_far', 'Elsewhere', Menus::toAddress('https://elsewhere.example/mm')),
            Menus::item('i_near', 'Near', Menus::toAddress('/mm-near')),
            Menus::with(
                Menus::item('i_new', 'Arrivals', Menus::toAddress('/mm-new')),
                ['badge' => 'New', 'hl' => true]
            ),
        ]);

        $nav = $this->printed();
        $far = $nav->one('./a', $nav->item('i_far'));
        $near = $nav->one('./a', $nav->item('i_near'));

        self::assertSame(
            [
                'outside: rel' => 'external noopener',
                'outside: marked' => true,
                'inside: rel' => '',
                'inside: marked' => false,
                'the highlighted item' => true,
                'an item not highlighted' => false,
                'the badge' => 'New',
                'badges of an item without one' => 0,
            ],
            [
                'outside: rel' => $far->getAttribute('rel'),
                'outside: marked' => in_array('mm__link--ext', PrintedNav::classes($far), true),
                'inside: rel' => $near->getAttribute('rel'),
                'inside: marked' => in_array('mm__link--ext', PrintedNav::classes($near), true),
                'the highlighted item' => in_array('mm__item--hl', PrintedNav::classes($nav->item('i_new')), true),
                'an item not highlighted' => in_array('mm__item--hl', PrintedNav::classes($nav->item('i_near')), true),
                'the badge' => $nav->one('.//*[' . PrintedNav::hasClass('mm__badge') . ']', $nav->item('i_new'))
                    ->textContent,
                'badges of an item without one' => count(
                    $nav->all('.//*[' . PrintedNav::hasClass('mm__badge') . ']', $nav->item('i_near'))
                ),
            ]
        );
    }

    #[Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testWithSubmenusOpeningOnClickTheTitleIsTheControlAndTheFirstLinkOfThePanelIsAllOfIt(): void
    {
        Menus::inHeader('Bar click', [$this->bagsWithTotes()], ['trigger' => 'click']);

        $nav = $this->printed();
        $item = $nav->item('i_bags');
        $control = $nav->one('./button[' . PrintedNav::hasClass('mm__link--toggle') . ']', $item);
        $panel = $nav->byId($control->getAttribute('aria-controls'));
        $first = $panel === null ? null : ($nav->all('.//a', $panel)[0] ?? null);

        self::assertSame(
            [
                'submenus open on' => 'click',
                'links beside the control' => 0,
                'the control is the title' => 'Bags',
                'the control is a link of the bar' => true,
                'aria-expanded' => 'false',
                'the first link of the panel' => 'All Bags',
                'it leads to the category' => true,
            ],
            [
                'submenus open on' => $nav->nav()->getAttribute('data-mm-trigger'),
                'links beside the control' => count($nav->all('./a', $item)),
                'the control is the title' => trim($control->textContent),
                'the control is a link of the bar' => in_array('mm__link', PrintedNav::classes($control), true),
                'aria-expanded' => $control->getAttribute('aria-expanded'),
                'the first link of the panel' => $first === null ? null : trim($first->textContent),
                'it leads to the category' => $first !== null
                    && str_ends_with($first->getAttribute('href'), self::BAGS_ADDRESS),
            ]
        );
    }

    #[Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testADropdownInsideADropdownIsPrintedNestedWithItsOwnControl(): void
    {
        Menus::inHeader('Bar nested', [
            Menus::dropdown(Menus::item('i_bags', 'Bags', Menus::toCategory($this->id('bags'))), [
                Menus::dropdown(Menus::item('i_totes', 'Totes', Menus::toAddress('/mm-totes')), [
                    Menus::item('i_canvas', 'Canvas', Menus::toAddress('/mm-canvas')),
                ]),
            ]),
        ]);

        $nav = $this->printed();
        $bags = $nav->byId($nav->one('./button', $nav->item('i_bags'))->getAttribute('aria-controls'));
        $totes = $nav->item('i_totes');
        $totesPanel = $nav->byId($nav->one('./button', $totes)->getAttribute('aria-controls'));
        $list = './ul[' . PrintedNav::hasClass('mm__list') . ']/li';

        self::assertSame(
            [
                'the outer panel is a dropdown' => true,
                'it lists Totes' => ['i_totes'],
                'Totes has its own panel' => true,
                'which lists Canvas' => ['i_canvas'],
            ],
            [
                'the outer panel is a dropdown' => $bags !== null
                    && in_array('mm__panel--drop', PrintedNav::classes($bags), true),
                'it lists Totes' => $this->keys($nav, $list, $bags),
                'Totes has its own panel' => $totesPanel !== null && $totesPanel->parentNode === $totes
                    && $totesPanel !== $bags,
                'which lists Canvas' => $this->keys($nav, $list, $totesPanel),
            ]
        );
    }

    #[Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testThePanelOfAnEntryWithoutALinkHoldsNoAllLink(): void
    {
        Menus::inHeader('Bar no link', [
            $this->bagsWithTotes(),
            Menus::dropdown(
                Menus::item('i_more', 'More'),
                [Menus::item('i_gifts', 'Gifts', Menus::toAddress('/mm-g'))]
            ),
        ]);

        $nav = $this->printed();
        $head = './/*[@data-mm-panel]/div[' . PrintedNav::hasClass('mm__head') . ']';
        $all = './a[' . PrintedNav::hasClass('mm__all') . ']';
        $moreHead = $nav->one($head, $nav->item('i_more'));
        $bagsHead = $nav->one($head, $nav->item('i_bags'));

        self::assertSame(
            ['More: back' => true, 'More: all' => [], 'Bags: all' => 'All Bags'],
            [
                'More: back' => $nav->has('.//button[' . PrintedNav::hasClass('mm__back') . ']', $moreHead),
                'More: all' => $nav->all($all, $moreHead),
                'Bags: all' => trim($nav->one($all, $bagsHead)->textContent),
            ]
        );
    }

    #[AppIsolation(true), Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testASubmenuOfAKindNoPartialPrintsIsItsControlAndAnEmptyPanel(): void
    {
        $this->withoutSubmenuPartials();
        Menus::inHeader('Bar unknown kind', [$this->bagsWithTotes()]);

        $nav = $this->printed();
        $item = $nav->item('i_bags');
        $control = $nav->one('./button[' . PrintedNav::hasClass('mm__toggle') . ']', $item);
        $panel = $nav->byId($control->getAttribute('aria-controls'));

        self::assertSame(
            ['the panel' => true, 'what it holds besides its head' => [], 'the entries of the dropdown' => []],
            [
                'the panel' => $panel !== null && $panel->parentNode === $item,
                'what it holds besides its head' => $panel === null
                    ? null
                    : $nav->all('./*[not(' . PrintedNav::hasClass('mm__head') . ')]', $panel),
                'the entries of the dropdown' => $nav->all('.//li', $item),
            ]
        );
    }

    #[AppIsolation(true), Config(MenuScriptInterface::XML_PATH_HOVER_DELAY, 320, 'store', 'default')]
    public function testWithoutAThemeFamilyTheMenuHasItsOwnBurgerAndItsConfigNamesNoWidth(): void
    {
        NoThemeFamily::install();
        Menus::inHeader('Bar no family', [$this->hiddenOnScreens()]);

        $nav = $this->printed();
        $burger = $nav->all('./button[' . PrintedNav::hasClass('mm__burger') . ']');
        $bar = $nav->one('./ul[' . PrintedNav::hasClass('mm__bar') . ']');

        self::assertSame(
            [
                'the config' => ['hoverDelay' => 320, 'submenus' => null],
                'the burger opens the bar' => [$bar->getAttribute('id')],
                'classes of an entry with screens it is not shown on' => ['mm__item'],
            ],
            [
                'the config' => $nav->config(),
                'the burger opens the bar' => array_map(
                    static fn (\DOMElement $button): string => $button->getAttribute('aria-controls'),
                    $burger
                ),
                'classes of an entry with screens it is not shown on' => PrintedNav::classes($nav->item('i_hidden')),
            ]
        );
    }

    #[AppIsolation(true), Config(MenuScriptInterface::XML_PATH_HOVER_DELAY, 320, 'store', 'default')]
    public function testWithAThemeFamilyThatOwnsTheDrawerTheMenuHasNoBurgerAndTheFamilysWidthAndScreens(): void
    {
        TrialFamily::install();
        Menus::inHeader('Bar family', [$this->hiddenOnScreens()]);

        $nav = $this->printed();

        self::assertSame(
            [
                'the config' => [
                    'hoverDelay' => 320,
                    'barFrom' => TrialFamily::BREAKPOINTS['wide'],
                    'submenus' => null,
                ],
                'burgers' => 0,
                "the family's screens it is not shown on" => ['mm__item', 'mm-hide-narrow'],
            ],
            [
                'the config' => $nav->config(),
                'burgers' => count($nav->all('.//*[' . PrintedNav::hasClass('mm__burger') . ']')),
                "the family's screens it is not shown on" => PrintedNav::classes($nav->item('i_hidden')),
            ]
        );
    }

    #[Cache('block_html', true), Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testTheHeadersMenuPrintedAgainByHandOnThePageHasIdsAndALabelOfItsOwn(): void
    {
        $code = Menus::inHeader('Bar twice', [$this->bagsWithTotes()])->getCode();

        $header = $this->printed();
        $byHand = $this->printed($code, 'footer.menu');

        self::assertSame(
            [
                'the labels of the two navigations' => ['Main', 'Bar twice'],
                "the header's bar" => 'mm-' . $code . '-bar',
                'the bar printed by hand' => 'mm-' . $code . '--footer-menu-bar',
                'ids the two prints share' => [],
                'the control printed by hand names its own panel' => true,
            ],
            [
                'the labels of the two navigations' => [
                    $header->nav()->getAttribute('aria-label'),
                    $byHand->nav()->getAttribute('aria-label'),
                ],
                "the header's bar" => $header->one('./ul')->getAttribute('id'),
                'the bar printed by hand' => $byHand->one('./ul')->getAttribute('id'),
                'ids the two prints share' => array_values(array_intersect($header->ids(), $byHand->ids())),
                'the control printed by hand names its own panel' => $byHand->byId(
                    $byHand->one('./button', $byHand->item('i_bags'))->getAttribute('aria-controls')
                ) !== null,
            ]
        );
    }

    public function testTheBottomBarIsANavOfFiveShortcutsAndItsMenuButtonNamesTheListOfTheMenu(): void
    {
        Menus::inHeader('Bar bottom', [Menus::item('i_sale', 'Sale', Menus::toAddress('/mm-sale'))], [
            'bottomBar' => true,
        ]);

        $menu = $this->printed();
        $nav = PrintedNav::bottomBarOf($this->bottomBarHtml());
        $links = $nav->all('./*[@data-mm-bottom-link]');
        $menuLink = $nav->one('./button[@data-mm-bottom-link="menu"]');
        $barFrom = static fn (PrintedNav $one): array => array_values(array_filter(
            PrintedNav::classes($one->nav()),
            static fn (string $class): bool => str_starts_with($class, 'mm--bar-')
        ));
        $store = Menus::get(StoreManagerInterface::class)->getStore(Menus::STORE_VIEW);
        self::assertInstanceOf(Store::class, $store);
        $hrefs = [];
        foreach ($nav->all('./a[@data-mm-bottom-link]') as $link) {
            $hrefs[$this->code($link)] = $link->getAttribute('href');
        }

        self::assertSame(
            [
                'it is named' => 'Shortcuts',
                'it gives way at the width the menu becomes a bar at' => $barFrom($menu),
                'the links, in order' => ['home', 'menu', 'search', 'account', 'bag'],
                'their labels' => ['Home', 'Menu', 'Search', 'Account', 'Bag'],
                'the links that lead to a page' => ['home', 'search', 'account', 'bag'],
                'home' => $store->getBaseUrl(),
                'the others lead to the search, the account and the cart' => [true, true, true],
                'the menu link opens the drawer' => [
                    true,
                    $menu->one('./ul[' . PrintedNav::hasClass('mm__bar') . ']')->getAttribute('id'),
                    'false',
                ],
                'each link is drawn twice, in outline and filled, for no screen reader' => [2, 2, 2, 2, 2],
                "the bag's number, which waits for the visitor's own cart" => ['bag', '', true],
            ],
            [
                'it is named' => $nav->nav()->getAttribute('aria-label'),
                'it gives way at the width the menu becomes a bar at' => $barFrom($nav),
                'the links, in order' => array_map($this->code(...), $links),
                'their labels' => array_map(static fn (\DOMElement $link): string => trim($link->textContent), $links),
                'the links that lead to a page' => array_keys($hrefs),
                'home' => $hrefs['home'] ?? '',
                'the others lead to the search, the account and the cart' => [
                    str_ends_with($hrefs['search'] ?? '', 'catalogsearch/advanced/'),
                    str_ends_with($hrefs['account'] ?? '', 'customer/account/'),
                    str_ends_with($hrefs['bag'] ?? '', 'checkout/cart/'),
                ],
                'the menu link opens the drawer' => [
                    $menuLink->hasAttribute('data-mm-drawer-toggle'),
                    $menuLink->getAttribute('aria-controls'),
                    $menuLink->getAttribute('aria-expanded'),
                ],
                'each link is drawn twice, in outline and filled, for no screen reader' => array_map(
                    fn (\DOMElement $link): int => count($nav->all('./span/svg[@aria-hidden="true"]', $link)),
                    $links
                ),
                "the bag's number, which waits for the visitor's own cart" => [
                    $this->code($nav->one('./a[*[@data-mm-bottom-count]]')),
                    $nav->one('.//*[@data-mm-bottom-count]')->textContent,
                    $nav->one('.//*[@data-mm-bottom-count]')->hasAttribute('hidden'),
                ],
            ]
        );
    }

    public function testWithoutTheBottomBarNothingOfItIsPrinted(): void
    {
        Menus::inHeader('Bar no bottom', [Menus::item('i_sale', 'Sale', Menus::toAddress('/mm-sale'))]);

        self::assertSame('', trim($this->bottomBarHtml()));
    }

    public function testAMenuWithStylesOfItsOwnLinksThemBeforeItsNavAndItsItemsShowTheirIconAndPicture(): void
    {
        $picture = Shop::picture(88, 88);
        $code = Menus::inHeader('Bar own styles', [
            Menus::with(Menus::item('i_offers', 'Offers', Menus::toAddress('/mm-offers')), ['ds' => [
                'bg' => '#1f3a2e',
                'ic' => ['k' => 'icon', 'v' => 'local_offer', 'pos' => 'before'],
            ]]),
            Menus::with(Menus::item('i_gifts', 'Gifts'), ['ds' => [
                'ic' => ['k' => 'img', 'v' => $picture, 'pos' => 'above'],
            ]]),
        ])->getCode();
        $plain = Menus::byHand('Bar no own styles', [Menus::item('i_plain', 'Plain')])->getCode();

        $html = $this->printedHtml();
        $plainHtml = $this->printedHtml($plain, 'plain.menu');
        $nav = PrintedNav::of($html);
        $offers = $nav->one('./a', $nav->item('i_offers'));
        $gifts = $nav->one('./span', $nav->item('i_gifts'));
        $icon = $offers->firstElementChild;
        $image = $gifts->firstElementChild;

        self::assertSame(
            [
                'the menus whose own stylesheets are linked before its nav' => [$code],
                'a stylesheet of its own linked by a menu with nothing to style' => [],
                'elements with a style attribute' => 0,
                'the icon, first in the title, a drawing a screen reader skips' => ['svg', 'true', 'false', 'Offers'],
                'a title with its icon before it is not marked' => false,
                'the picture, first in the title, sized, shown at once, with no text of its own' => [
                    'img',
                    '',
                    '44',
                    '44',
                    '',
                    'Gifts',
                ],
                'a title with its picture above it is marked' => true,
            ],
            [
                'the menus whose own stylesheets are linked before its nav' => $this->ownStylesheetsBeforeTheNav(
                    $html
                ),
                'a stylesheet of its own linked by a menu with nothing to style' => $this->ownStylesheetsBeforeTheNav(
                    $plainHtml
                ),
                'elements with a style attribute' => substr_count($html, ' style='),
                'the icon, first in the title, a drawing a screen reader skips' => [
                    $icon?->nodeName,
                    $icon?->getAttribute('aria-hidden'),
                    $icon?->getAttribute('focusable'),
                    trim($offers->textContent),
                ],
                'a title with its icon before it is not marked' => in_array(
                    'mm__link--above',
                    PrintedNav::classes($offers),
                    true
                ),
                'the picture, first in the title, sized, shown at once, with no text of its own' => [
                    $image?->nodeName,
                    $image?->getAttribute('alt'),
                    $image?->getAttribute('width'),
                    $image?->getAttribute('height'),
                    $image?->getAttribute('loading'),
                    trim($gifts->textContent),
                ],
                'a title with its picture above it is marked' => in_array(
                    'mm__link--above',
                    PrintedNav::classes($gifts),
                    true
                ),
            ]
        );
    }

    public function testAnItemsIconFromASetIsDrawnTheWayThatSetIsDrawnBesideOneOfTheMenusOwn(): void
    {
        Menus::inHeader('Bar icon sets', [
            Menus::with(Menus::item('i_visit', 'Visit us'), ['ds' => [
                'ic' => ['k' => 'icon', 'v' => 'house', 'set' => 'lucide', 'pos' => 'before'],
            ]]),
            Menus::with(Menus::item('i_offers', 'Offers'), ['ds' => [
                'ic' => ['k' => 'icon', 'v' => 'local_offer', 'pos' => 'before'],
            ]]),
        ]);

        $nav = PrintedNav::of($this->printedHtml());
        $drawn = array_map(
            static function (string $item) use ($nav): array {
                $icon = $nav->one('./span', $nav->item($item))->firstElementChild;

                return [
                    $icon?->getAttribute('viewbox'),
                    $icon?->getAttribute('fill'),
                    $icon?->getAttribute('stroke'),
                ];
            },
            ['i_visit', 'i_offers']
        );

        self::assertSame(
            [['0 0 24 24', 'none', 'currentColor'], ['0 -960 960 960', 'currentColor', '']],
            $drawn
        );
    }

    /**
     * The item Bags, linking to its category, with a dropdown of one item
     *
     * @return array<string, mixed>
     */
    private function bagsWithTotes(): array
    {
        return Menus::dropdown(
            Menus::item('i_bags', 'Bags', Menus::toCategory($this->id('bags'))),
            [Menus::item('i_totes', 'Totes', Menus::toAddress('/mm-totes'))]
        );
    }

    /**
     * An item not shown on a screen of the trial family's set, and on one of another set
     *
     * @return array<string, mixed>
     */
    private function hiddenOnScreens(): array
    {
        return Menus::with(
            Menus::item('i_hidden', 'Hidden', Menus::toAddress('/mm-hidden')),
            ['hide' => [TrialFamily::CODE => ['narrow' => true], 'other' => ['wide' => true]]]
        );
    }

    /**
     * Leave every kind of submenu without a partial for the rest of the test
     */
    private function withoutSubmenuPartials(): void
    {
        $objects = Bootstrap::getObjectManager();
        self::assertInstanceOf(ObjectManager::class, $objects);
        $objects->configure([SubmenuRenderers::class => ['arguments' => ['renderers' => []]]]);
        $objects->removeSharedInstance(SubmenuRenderers::class);
    }

    /**
     * Print the header's menu, or a menu placed by hand, with a new block, as a new request does
     */
    private function printed(string $menuCode = '', string $blockName = ''): PrintedNav
    {
        return PrintedNav::of($this->printedHtml($menuCode, $blockName));
    }

    /**
     * What the block of the header's menu, or of a menu placed by hand, prints, as a new request does
     */
    private function printedHtml(string $menuCode = '', string $blockName = ''): string
    {
        Menus::newRequest();
        $block = Menus::get(LayoutInterface::class)->createBlock(
            Menu::class,
            $blockName,
            $menuCode === '' ? [] : ['data' => ['menu_code' => $menuCode]]
        );
        self::assertInstanceOf(Menu::class, $block);

        return $block->toHtml();
    }

    /**
     * The identifiers of the menus whose own stylesheets a print links before its nav
     *
     * @return list<string>
     */
    private function ownStylesheetsBeforeTheNav(string $html): array
    {
        $document = new \DOMDocument();
        $document->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>',
            LIBXML_NOERROR | LIBXML_NOWARNING
        );
        $links = (new \DOMXPath($document))->query(
            '//nav/preceding::link[@rel="stylesheet" and contains(@href, "mega_menu/styles")]'
        );
        $menus = [];
        foreach ($links === false ? [] : $links as $link) {
            if ($link instanceof \DOMElement) {
                parse_str((string)parse_url($link->getAttribute('href'), PHP_URL_QUERY), $query);
                $menus[] = is_string($query['menu'] ?? null) ? $query['menu'] : '';
            }
        }

        return $menus;
    }

    /**
     * The keys of the items an expression finds in an element
     *
     * @return list<string>|null Null when there is no element
     */
    private function keys(PrintedNav $nav, string $expression, ?\DOMElement $context): ?array
    {
        return $context === null ? null : array_map(
            static fn (\DOMElement $item): string => $item->getAttribute('data-mm-key'),
            $nav->all($expression, $context)
        );
    }

    /**
     * What the block at the end of the page prints for the header's menu
     *
     * @return string
     */
    private function bottomBarHtml(): string
    {
        Menus::newRequest();
        $block = Menus::get(LayoutInterface::class)->createBlock(
            Menu::class,
            '',
            ['data' => ['template' => 'Hryvinskyi_MegaMenuFrontend::bottom-bar.phtml']]
        );
        self::assertInstanceOf(Menu::class, $block);

        return $block->toHtml();
    }

    private function code(\DOMElement $link): string
    {
        return $link->getAttribute('data-mm-bottom-link');
    }

    private function id(string $fixture): int
    {
        $object = DataFixtureStorageManager::getStorage()->get($fixture);
        self::assertInstanceOf(AbstractModel::class, $object);
        $id = $object->getId();
        self::assertIsNumeric($id);

        return (int)$id;
    }
}
