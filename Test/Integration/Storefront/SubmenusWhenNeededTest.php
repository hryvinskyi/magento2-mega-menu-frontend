<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuFrontend\Block\Menu;
use Hryvinskyi\MegaMenuFrontend\Block\Submenus;
use Hryvinskyi\MegaMenuFrontend\Model\Render\SubmenusAddress;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PanelShop as Shop;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PrintedNav;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Cms\Test\Fixture\Block as CmsBlockFixture;
use Magento\Customer\Model\Context as CustomerContext;
use Magento\Framework\App\Cache\Type\Block as BlockCache;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\Pdo\Mysql;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A menu whose submenus are loaded when first needed, printed by its blocks with the block cache on: the page holds
 * the bar, empty panels and the address the submenus are asked from; the answer of that address fills each of them
 */
#[AppArea('frontend'), DbIsolation(true), Cache('block_html', true)]
class SubmenusWhenNeededTest extends TestCase
{
    private const SUBMENUS = 'hryvinskyi_mega_menu/loading/submenus';
    private const SHOW_EMPTY_CATEGORIES = 'hryvinskyi_mega_menu/catalog/empty';
    private const WHEN_FIRST_NEEDED = 'needed';
    private const WRITTEN_TABLE = '`hryvinskyi_mega_menu_written`';
    private const DOCUMENT_COLUMN = '`document`';
    private const NOT_THIS_RULES_TABLES = '/`(catalog_|cataloginventory_|inventory_|cms_|customer_|eav_|url_rewrite)/';
    /**
     * Every parameter of the address, the signature of its facts included: an answer reads none of them without it
     */
    private const ADDRESS_PARAMETERS = ['menu', 'print', 'type', 'category', 'cms', 'sig'];

    protected function setUp(): void
    {
        Menus::get(CacheInterface::class)->clean([BlockCache::CACHE_TAG]);
        $this->onHomePage();
    }

    protected function tearDown(): void
    {
        Menus::get(CacheInterface::class)->clean([BlockCache::CACHE_TAG]);
        Menus::get(HttpContext::class)->unsValue(CustomerContext::CONTEXT_GROUP);
        $this->onHomePage();
    }

    #[
        Config(self::SUBMENUS, self::WHEN_FIRST_NEEDED, 'store', 'default'),
        Config(self::SHOW_EMPTY_CATEGORIES, 'show'),
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-needed-bags'], as: 'bags'),
        DataFixture(ProductFixture::class, ['name' => 'Needed tote', 'category_ids' => ['$bags.id$']], as: 'tote'),
        DataFixture(CmsBlockFixture::class, ['identifier' => 'mm-needed-help'], as: 'help'),
    ]
    public function testAPageHoldsTheLinksOfTheBarTheHeadsOfThePanelsAndTheAddressOfTheSubmenusAndReadsNothingTheyNeed(): void
    {
        Shop::ready([Shop::id('bags')], [Shop::id('tote')]);
        $bags = Menus::toCategory(Shop::id('bags'));
        Menus::inHeader('Needed print', [
            Menus::mega(Menus::item('i_bags', 'Bags', Menus::toAddress('/mm-needed-bags')), [
                Menus::column('c_bags', 12, [
                    Menus::links('b_care', 'Care', [
                        Menus::link('l_care', 'Care guide', Menus::toAddress('/mm-needed-care')),
                    ]),
                    Menus::block('b_new', 'products', ['src' => 'new', 'cat' => $bags, 'n' => 1]),
                    Menus::block('b_help', 'cms', ['ident' => 'mm-needed-help']),
                ]),
            ]),
            Menus::dropdown(Menus::item('i_sale', 'Sale', Menus::toAddress('/mm-needed-sale')), [
                Menus::item('i_shoes', 'Shoes', Menus::toAddress('/mm-needed-shoes')),
            ]),
            Menus::item('i_new', 'New in', Menus::toAddress('/mm-needed-new')),
        ]);

        [$html, $queries] = $this->printed($this->menuBlock());
        $nav = PrintedNav::of($html);
        $submenus = $nav->config()['submenus'] ?? null;
        $path = static fn (\DOMElement $link): string => (string)preg_replace(
            '#^/index\.php#',
            '',
            (string)parse_url($link->getAttribute('href'), PHP_URL_PATH)
        );

        self::assertSame(
            [
                'the links of the bar' => ['/mm-needed-bags', '/mm-needed-sale', '/mm-needed-new'],
                'panels that hold something besides their head' => [],
                'where the head of a panel leads' => ['/mm-needed-bags', '/mm-needed-sale'],
                'ways back in the heads' => 2,
                'panels marked as empty' => 2,
                'an address of a submenu\'s link in the page' => false,
                'the config names an address and a key' => [true, true],
                'reads the written menu' => true,
                'reads a table of the catalogue, CMS, inventory or customers' => [],
            ],
            [
                'the links of the bar' => array_map(
                    $path,
                    $nav->all('./ul/li/a[' . PrintedNav::hasClass('mm__link') . ']')
                ),
                'panels that hold something besides their head' => array_map(
                    static fn (\DOMElement $panel): string => $panel->getAttribute('id'),
                    $nav->all('.//*[@data-mm-panel][*[not(' . PrintedNav::hasClass('mm__head') . ')]]')
                ),
                'where the head of a panel leads' => array_map(
                    $path,
                    $nav->all('.//*[@data-mm-panel]/div[' . PrintedNav::hasClass('mm__head') . ']/a')
                ),
                'ways back in the heads' => count(
                    $nav->all('.//*[@data-mm-panel]//button[' . PrintedNav::hasClass('mm__back') . ']')
                ),
                'panels marked as empty' => count($nav->all('.//*[@data-mm-panel][@data-mm-empty]')),
                'an address of a submenu\'s link in the page' =>
                    str_contains($html, '/mm-needed-care') || str_contains($html, '/mm-needed-shoes'),
                'the config names an address and a key' => [
                    is_array($submenus) && is_string($submenus['url'] ?? null)
                        && str_contains($submenus['url'], 'mega_menu/submenus'),
                    is_array($submenus) && is_string($submenus['key'] ?? null) && $submenus['key'] !== '',
                ],
                'reads the written menu' => $this->anyNames($queries, self::WRITTEN_TABLE),
                'reads a table of the catalogue, CMS, inventory or customers' => array_values(array_filter(
                    $queries,
                    static fn (string $query): bool => preg_match(self::NOT_THIS_RULES_TABLES, $query) === 1
                )),
            ]
        );
    }

    #[Config(self::SUBMENUS, self::WHEN_FIRST_NEEDED, 'store', 'default')]
    public function testACustomerOfAnotherGroupIsGivenTheSameAddressUnderAnotherKey(): void
    {
        Menus::inHeader('Needed keys', [Menus::panel(Menus::item('i_bags', 'Bags'))]);

        $guest = $this->submenusOf($this->printedFor(0));
        $customer = $this->submenusOf($this->printedFor(2));

        self::assertSame(
            ['the same address' => true, 'another key' => true],
            [
                'the same address' => $guest['url'] !== '' && $guest['url'] === $customer['url'],
                'another key' => $guest['key'] !== $customer['key'],
            ]
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function prints(): array
    {
        return [
            'the header\'s print' => [''],
            'a print placed by hand, whose ids carry its name' => ['mm.needed.by_hand'],
        ];
    }

    #[Config(self::SUBMENUS, self::WHEN_FIRST_NEEDED, 'store', 'default')]
    #[DataProvider('prints')]
    public function testTheAnswerOfTheAddressAPrintNamesFillsEveryEmptyPanelOfThatPrint(string $blockName): void
    {
        $menu = Menus::inHeader('Needed answer', [
            Menus::panel(Menus::item('i_bags', 'Bags')),
            Menus::dropdown(Menus::item('i_sale', 'Sale'), [
                Menus::item('i_shoes', 'Shoes', Menus::toAddress('/mm-needed-shoes')),
            ]),
            Menus::item('i_new', 'New in'),
        ]);
        [$page] = $this->printed($this->menuBlock($blockName, $blockName === '' ? '' : $menu->getCode()));
        $nav = PrintedNav::of($page);
        $this->askFrom($this->submenusOf($page)['url']);

        [$answer] = $this->printed($this->submenusBlock());

        self::assertSame(
            [
                'the panels the answer fills' => array_map(
                    static fn (\DOMElement $panel): string => $panel->getAttribute('id'),
                    $nav->all('.//*[@data-mm-panel][@data-mm-empty]')
                ),
                'the link inside the dropdown' => true,
            ],
            [
                'the panels the answer fills' => $this->filledPanels($answer),
                'the link inside the dropdown' => str_contains($answer, '/mm-needed-shoes'),
            ]
        );
    }

    public function testASecondAnswerOfTheSameAddressAndVariantDoesNotReadTheMenusDocument(): void
    {
        $menu = Menus::inHeader('Needed warm', [Menus::panel(Menus::item('i_bags', 'Bags'))]);
        $this->askFrom(Menus::get(SubmenusAddress::class)->urlOf($menu->getCode(), '', '', null, null));

        [$first, $firstQueries] = $this->printed($this->submenusBlock());
        [$second, $secondQueries] = $this->printed($this->submenusBlock());

        self::assertSame(
            ['answers' => [true, true], 'reads the document' => [true, false]],
            [
                'answers' => [$this->filledPanels($first) !== [], $this->filledPanels($second) !== []],
                'reads the document' => [
                    $this->readsTheDocument($firstQueries),
                    $this->readsTheDocument($secondQueries),
                ],
            ]
        );
    }

    /**
     * The ids the answer's parts name for the panels they fill
     *
     * @return list<string>
     */
    private function filledPanels(string $answer): array
    {
        preg_match_all('/<div data-mm-for="([^"]+)"/', $answer, $found);

        return $found[1];
    }

    /**
     * The submenus' part of a print's config
     *
     * @return array{url: string, key: string}
     */
    private function submenusOf(string $html): array
    {
        $submenus = PrintedNav::of($html)->config()['submenus'] ?? null;
        self::assertIsArray($submenus, 'The print names no address of its submenus.');
        $url = $submenus['url'] ?? null;
        $key = $submenus['key'] ?? null;
        self::assertIsString($url);
        self::assertIsString($key);

        return ['url' => $url, 'key' => $key];
    }

    /**
     * Make the request one that asks the address, as the script does
     */
    private function askFrom(string $url): void
    {
        parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
        $request = Menus::get(RequestInterface::class);
        self::assertInstanceOf(HttpRequest::class, $request);
        foreach (self::ADDRESS_PARAMETERS as $name) {
            $request->setParam($name, $query[$name] ?? null);
        }
    }

    private function menuBlock(string $name = '', string $menuCode = ''): AbstractBlock
    {
        $layout = Menus::get(LayoutInterface::class);
        $block = $menuCode === ''
            ? $layout->createBlock(Menu::class, $name)
            : $layout->createBlock(Menu::class, $name, ['data' => ['menu_code' => $menuCode]]);
        self::assertInstanceOf(Menu::class, $block);

        return $block;
    }

    private function submenusBlock(): AbstractBlock
    {
        $block = Menus::get(LayoutInterface::class)->createBlock(Submenus::class);
        self::assertInstanceOf(Submenus::class, $block);

        return $block;
    }

    /**
     * Print the header's menu for a visitor of a customer group, as a new request does
     */
    private function printedFor(int $customerGroupId): string
    {
        Menus::get(HttpContext::class)->setValue(CustomerContext::CONTEXT_GROUP, $customerGroupId, 0);

        return $this->printed($this->menuBlock())[0];
    }

    /**
     * Print a block as a new request does, and the queries the printing ran
     *
     * @return array{string, list<string>}
     */
    private function printed(AbstractBlock $block): array
    {
        Menus::newRequest();
        $connection = Menus::get(ResourceConnection::class)->getConnection();
        self::assertInstanceOf(Mysql::class, $connection);
        $profiler = $connection->getProfiler();
        $profiler->setEnabled(true);
        $profiler->clear();
        try {
            $html = $block->toHtml();
            $profiles = $profiler->getQueryProfiles();
        } finally {
            $profiler->setEnabled(false);
        }
        $queries = [];
        foreach (is_array($profiles) ? $profiles : [] as $profile) {
            self::assertInstanceOf(\Zend_Db_Profiler_Query::class, $profile);
            $queries[] = $profile->getQuery();
        }

        return [$html, $queries];
    }

    private function onHomePage(): void
    {
        $request = Menus::get(RequestInterface::class);
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setRouteName('cms')->setControllerName('index')->setActionName('index');
        foreach (self::ADDRESS_PARAMETERS as $name) {
            $request->setParam($name, null);
        }
    }

    /**
     * @param list<string> $queries
     */
    private function readsTheDocument(array $queries): bool
    {
        foreach ($queries as $query) {
            if (str_contains($query, self::WRITTEN_TABLE) && str_contains($query, self::DOCUMENT_COLUMN)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string> $queries
     */
    private function anyNames(array $queries, string $text): bool
    {
        foreach ($queries as $query) {
            if (str_contains($query, $text)) {
                return true;
            }
        }

        return false;
    }
}
