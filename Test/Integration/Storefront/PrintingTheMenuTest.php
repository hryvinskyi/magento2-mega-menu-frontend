<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuFrontend\Block\Menu;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PanelShop as Shop;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PrintedNav;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Catalog\Test\Fixture\SelectAttribute as SelectAttributeFixture;
use Magento\Cms\Api\BlockRepositoryInterface;
use Magento\Cms\Model\Block as CmsBlock;
use Magento\Customer\Model\Context as CustomerContext;
use Magento\Framework\App\Cache\Type\Block as BlockCache;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\Pdo\Mysql;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The header's menu printed by its block with the block cache on: what it reads, what one cached copy serves, and
 * who it is printed for
 */
#[
    AppArea('frontend'),
    DbIsolation(true),
    Cache('block_html', true),
    DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-printing-bags'], as: 'bags'),
]
class PrintingTheMenuTest extends TestCase
{
    private const WRITTEN_TABLE = '`hryvinskyi_mega_menu_written`';
    private const DOCUMENT_COLUMN = '`document`';
    private const NOT_THIS_RULES_TABLES = '/`(catalog_|cataloginventory_|inventory_|cms_|customer_|eav_|url_rewrite)/';
    private const SHOW_EMPTY_CATEGORIES = 'hryvinskyi_mega_menu/catalog/empty';
    /**
     * Tables that hold rows of products; the definitions of attributes, which the platform's price renderer and its
     * list of attributes read as on every product list, are not rows of a product
     */
    private const PRODUCT_TABLES = '/`(catalog_product_|catalog_category_product|cataloginventory_|inventory_)/';
    private const PRODUCT_IDS = '/`?(?:entity_id|product_id|row_id)`?\s*(?:IN\s*\(([^)]*)\)|=\s*\'?(\d+)\'?)/i';
    private const PRICE_RENDERER = 'product.price.render.default';
    private const CMS_BLOCK = 'mm-printing-help';
    private const TRADE_ONLY = 'Trade prices only';

    protected function setUp(): void
    {
        Menus::get(CacheInterface::class)->clean([BlockCache::CACHE_TAG]);
        $this->onPage('cms', 'index', 'index');
    }

    protected function tearDown(): void
    {
        Shop::removePictures();
        Menus::get(CacheInterface::class)->clean([BlockCache::CACHE_TAG]);
        Menus::get(HttpContext::class)->unsValue(CustomerContext::CONTEXT_GROUP);
        $this->onPage('cms', 'index', 'index');
    }

    #[Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testPrintingWithColdCachesReadsTheWrittenMenuAndNoTableOfTheCatalogueCmsInventoryOrCustomers(): void
    {
        $menu = $this->headerMenuLinkingToBags('Printing cold');

        [$html, $queries] = $this->printed();

        self::assertStringContainsString('data-mm="' . $menu . '"', $html);
        self::assertSame(
            ['reads the written menu' => true, 'reads a table of the catalogue, CMS, inventory or customers' => []],
            [
                'reads the written menu' => $this->anyNames($queries, self::WRITTEN_TABLE),
                'reads a table of the catalogue, CMS, inventory or customers' => array_values(array_filter(
                    $queries,
                    static fn (string $query): bool => preg_match(self::NOT_THIS_RULES_TABLES, $query) === 1
                )),
            ]
        );
    }

    #[Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testAnotherPageOfTheSameStoreViewAndVariantDoesNotReadTheMenusDocumentAgain(): void
    {
        $menu = $this->headerMenuLinkingToBags('Printing warm');
        [, $first] = $this->printed();
        self::assertTrue($this->readsTheDocument($first), 'The first print reads the document.');
        $this->onPage('catalog', 'category', 'view', $this->id('bags'));

        [$html, $second] = $this->printed();

        self::assertSame(
            ['prints the menu' => true, 'reads the document' => false],
            [
                'prints the menu' => str_contains($html, 'data-mm="' . $menu . '"'),
                'reads the document' => $this->readsTheDocument($second),
            ]
        );
    }

    #[Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testTheLinkToTheCategoryViewedIsMarkedAsTheCurrentPageWhileOneCachedCopyServesEveryPage(): void
    {
        $this->headerMenuLinkingToBags('Printing current');
        $link = 'data-mm-target="c' . $this->id('bags') . '"';

        $this->onPage('catalog', 'category', 'view', $this->id('bags'));
        [$categoryPage] = $this->printed();
        $this->onPage('cms', 'index', 'index');
        [$homePage, $homeQueries] = $this->printed();

        self::assertSame(
            [
                'the category page marks its link' => true,
                'the home page prints the link' => true,
                'the home page marks it' => false,
                'the home page reads the document' => false,
            ],
            [
                'the category page marks its link' => str_contains($categoryPage, $link . ' aria-current="page"'),
                'the home page prints the link' => str_contains($homePage, $link),
                'the home page marks it' => str_contains($homePage, 'aria-current'),
                'the home page reads the document' => $this->readsTheDocument($homeQueries),
            ]
        );
    }

    public function testAGuestAndACustomerOfAGroupThatARuleLeavesOutAreShownDifferentMenusOnTheSamePage(): void
    {
        Menus::inHeader('Printing groups', [
            Menus::item('i_sale', 'Sale'),
            Menus::item('i_trade', 'Trade prices', null, Menus::rule('customer_group', '!=', '1')),
        ]);

        [$guest] = $this->printedFor(0);
        [$customer] = $this->printedFor(1);

        self::assertSame(
            ['guest' => [true, true], 'customer of group 1' => [true, false]],
            [
                'guest' => [str_contains($guest, 'Sale'), str_contains($guest, 'Trade prices')],
                'customer of group 1' => [str_contains($customer, 'Sale'), str_contains($customer, 'Trade prices')],
            ]
        );
    }

    #[
        Config(self::SHOW_EMPTY_CATEGORIES, 'show'),
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-printing-bags'], as: 'bags'),
        DataFixture(
            SelectAttributeFixture::class,
            ['attribute_code' => 'mm_printing_colour', 'is_filterable' => true],
            as: 'colour'
        ),
        DataFixture(
            CategoryFixture::class,
            ['name' => 'Totes', 'url_key' => 'mm-printing-totes', 'parent_id' => '$bags.id$'],
            as: 'totes'
        ),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$bags.id$', '$totes.id$'], 'mm_printing_colour' => '$colour.option_1$'],
            as: 'tote'
        ),
    ]
    public function testAPanelOfCategoriesLinksAFilterAndABannerReadsNoTableOfTheCatalogueOrCustomers(): void
    {
        Shop::ready([$this->id('bags'), $this->id('totes')], [$this->id('tote')]);
        $bags = Menus::toCategory($this->id('bags'));
        Menus::inHeader('Printing a panel', [
            Menus::mega(Menus::item('i_bags', 'Bags', $bags), [
                Menus::column('c_bags', 12, [
                    Menus::block('b_cats', 'cats', ['root' => $bags, 'count' => true]),
                    Menus::links('b_links', 'Care', [Menus::link('l_care', 'Care guide', Menus::toAddress('/c'))]),
                    Menus::block('b_filter', 'filter', ['attr' => 'mm_printing_colour', 'cat' => $bags]),
                    Menus::block('b_banner', 'banner', [
                        'img' => ['file' => Shop::picture(600, 300), 'w' => 300, 'h' => 150],
                        't' => ['*' => 'Summer'],
                    ]),
                ]),
            ]),
        ]);

        [$html, $queries] = $this->printed();
        $nav = PrintedNav::of($html);

        self::assertSame(
            [
                'blocks printed' => ['b_cats', 'b_links', 'b_filter', 'b_banner'],
                'reads a table of the catalogue, CMS, inventory or customers' => [],
            ],
            [
                'blocks printed' => array_map(
                    static fn (\DOMElement $block): string => $block->getAttribute('data-mm-part'),
                    $nav->all('.//*[' . PrintedNav::hasClass('mm__block') . ']')
                ),
                'reads a table of the catalogue, CMS, inventory or customers' => array_values(array_filter(
                    $queries,
                    static fn (string $query): bool => preg_match(self::NOT_THIS_RULES_TABLES, $query) === 1
                )),
            ]
        );
    }

    #[
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-printing-bags'], as: 'bags'),
        DataFixture(CategoryFixture::class, ['name' => 'Shoes', 'url_key' => 'mm-printing-shoes'], as: 'shoes'),
        DataFixture(ProductFixture::class, ['name' => 'Tote one', 'category_ids' => ['$bags.id$']], as: 'one'),
        DataFixture(ProductFixture::class, ['name' => 'Tote two', 'category_ids' => ['$bags.id$']], as: 'two'),
        DataFixture(ProductFixture::class, ['name' => 'Boot', 'category_ids' => ['$shoes.id$']], as: 'boot'),
    ]
    public function testAProductsBlockReadsOnlyTheRowsOfTheProductsItShowsFoundByTheirIds(): void
    {
        $shown = [$this->id('one'), $this->id('two')];
        Shop::ready([$this->id('bags'), $this->id('shoes')], [...$shown, $this->id('boot')]);
        $this->productsBlockOfBags('Printing products');
        $layout = Menus::get(LayoutInterface::class);
        $layout->unsetElement(self::PRICE_RENDERER);
        $layoutHadThePriceRenderer = $layout->getBlock(self::PRICE_RENDERER) !== false;

        [$html, $queries] = $this->printed();
        $nav = PrintedNav::of($html);
        $cards = [];
        foreach ($nav->all('.//*[' . PrintedNav::hasClass('mm__product') . ']') as $card) {
            $link = $nav->one('.//a[' . PrintedNav::hasClass('mm__card') . ']', $card);
            $cards[trim($link->textContent)] = [
                'leads to the product' => str_contains($link->getAttribute('href'), $this->urlKey(
                    trim($link->textContent) === 'Tote one' ? 'one' : 'two'
                )),
                'has a price' => $nav->has('.//*[@data-price-amount]', $card),
            ];
        }
        ksort($cards);
        $catalogue = array_values(array_filter(
            $queries,
            static fn (string $query): bool => preg_match(self::PRODUCT_TABLES, $query) === 1
        ));

        self::assertSame(
            [
                'the layout had the price renderer' => false,
                'cards' => [
                    'Tote one' => ['leads to the product' => true, 'has a price' => true],
                    'Tote two' => ['leads to the product' => true, 'has a price' => true],
                ],
                'reads catalogue rows' => true,
                'catalogue queries not restricted to the shown products' => [],
            ],
            [
                'the layout had the price renderer' => $layoutHadThePriceRenderer,
                'cards' => $cards,
                'reads catalogue rows' => $catalogue !== [],
                'catalogue queries not restricted to the shown products' => array_values(array_filter(
                    $catalogue,
                    fn (string $query): bool => !$this->restrictedTo($query, $shown)
                )),
            ]
        );
    }

    #[
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-printing-bags'], as: 'bags'),
        DataFixture(
            ProductFixture::class,
            [
                'name' => 'Trade tote',
                'price' => 10,
                'category_ids' => ['$bags.id$'],
                'tier_prices' => [['customer_group_id' => 1, 'qty' => 1, 'value' => 7]],
            ],
            as: 'tote'
        ),
    ]
    public function testAGuestAndACustomerOfAGroupWithItsOwnPriceAreShownTheirOwnPriceFromCopiesCachedApart(): void
    {
        Shop::ready([$this->id('bags')], [$this->id('tote')]);
        $this->productsBlockOfBags('Printing prices');

        [$guest] = $this->printedFor(0);
        [$customer] = $this->printedFor(1);
        [$guestAgain, $againQueries] = $this->printedFor(0);

        self::assertSame(
            ['guest' => '10', 'customer of group 1' => '7', 'guest again' => '10', 'reads the document again' => false],
            [
                'guest' => $this->priceOf($guest),
                'customer of group 1' => $this->priceOf($customer),
                'guest again' => $this->priceOf($guestAgain),
                'reads the document again' => $this->readsTheDocument($againQueries),
            ]
        );
    }

    public function testACmsBlockThatShowsOneGroupMoreThanAnotherIsNotServedFromOneCopyToBoth(): void
    {
        $inside = Menus::byHand('Printing inside a block', [
            Menus::item('i_trade', self::TRADE_ONLY, null, Menus::rule('customer_group', '!=', '1')),
        ])->getCode();
        $this->cmsBlockPrinting($inside);
        Menus::inHeader('Printing a CMS block', [
            Menus::mega(Menus::item('i_help', 'Help', Menus::toAddress('/mm-printing-help')), [
                Menus::column('c_help', 12, [Menus::block('b_help', 'cms', ['ident' => self::CMS_BLOCK])]),
            ]),
        ]);

        [$customer] = $this->printedFor(1);
        [$guest] = $this->printedFor(0);

        self::assertSame(
            ['customer of group 1' => false, 'guest' => true],
            [
                'customer of group 1' => str_contains($customer, self::TRADE_ONLY),
                'guest' => str_contains($guest, self::TRADE_ONLY),
            ]
        );
    }

    /**
     * A CMS block whose content holds a widget that shows one customer group more than another
     */
    private function cmsBlockPrinting(string $menuCode): void
    {
        $block = Menus::create(CmsBlock::class);
        $block->setIdentifier(self::CMS_BLOCK)
            ->setTitle('Printing help')
            ->setContent(sprintf('{{widget type="%s" menu_code="%s"}}', Menu::class, $menuCode))
            ->setIsActive(true);
        $block->setData('stores', [0]);
        Menus::get(BlockRepositoryInterface::class)->save($block);
    }

    /**
     * Publish a header menu of two items, one linking to the category Bags, and give its identifier
     */
    private function headerMenuLinkingToBags(string $name): string
    {
        return Menus::inHeader($name, [
            Menus::item('i_sale', 'Sale'),
            Menus::item('i_bags', 'Bags', Menus::toCategory($this->id('bags'))),
        ])->getCode();
    }

    /**
     * Publish a header menu whose item Bags opens a panel with a products block of the newest two of Bags
     */
    private function productsBlockOfBags(string $name): void
    {
        Menus::inHeader($name, [
            Menus::mega(Menus::item('i_bags', 'Bags', Menus::toAddress('/mm-bags')), [
                Menus::column('c_new', 12, [Menus::block('b_new', 'products', [
                    'src' => 'new',
                    'cat' => Menus::toCategory($this->id('bags')),
                    'n' => 2,
                ])]),
            ]),
        ]);
    }

    /**
     * The price of the one product card a print holds, as its price box gives the amount
     */
    private function priceOf(string $html): string
    {
        $nav = PrintedNav::of($html);
        $card = $nav->one('.//*[' . PrintedNav::hasClass('mm__product') . ']');

        return ($nav->all('.//*[@data-price-amount]', $card)[0] ?? null)?->getAttribute('data-price-amount') ?? '';
    }

    /**
     * Whether a query is restricted to products by their ids, and to none but these
     *
     * @param list<int> $ids
     */
    private function restrictedTo(string $query, array $ids): bool
    {
        if (preg_match_all(self::PRODUCT_IDS, $query, $matches, PREG_SET_ORDER) < 1) {
            return false;
        }
        foreach ($matches as $match) {
            $numbers = preg_split('/\D+/', ($match[1] ?? '') . ($match[2] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
            $named = array_map('intval', $numbers === false ? [] : $numbers);
            if ($named === [] || array_diff($named, $ids) !== []) {
                return false;
            }
        }

        return true;
    }

    /**
     * The address key of a product a fixture made
     */
    private function urlKey(string $fixture): string
    {
        $object = DataFixtureStorageManager::getStorage()->get($fixture);
        self::assertInstanceOf(AbstractModel::class, $object);
        $urlKey = $object->getData('url_key');
        self::assertIsString($urlKey);

        return $urlKey;
    }

    /**
     * Print the header's menu for a visitor of a customer group, as a new request does
     *
     * @return array{string, list<string>}
     */
    private function printedFor(int $customerGroupId): array
    {
        Menus::get(HttpContext::class)->setValue(CustomerContext::CONTEXT_GROUP, $customerGroupId, 0);

        return $this->printed();
    }

    /**
     * Print the header's menu with a new block, as a new request does, and the queries the printing ran
     *
     * @return array{string, list<string>}
     */
    private function printed(): array
    {
        Menus::newRequest();
        $block = Menus::get(LayoutInterface::class)->createBlock(Menu::class);
        self::assertInstanceOf(Menu::class, $block);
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

    /**
     * Make the request one of a page with this full action name
     */
    private function onPage(string $route, string $controller, string $action, ?int $id = null): void
    {
        $request = Menus::get(RequestInterface::class);
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setRouteName($route)->setControllerName($controller)->setActionName($action);
        $request->setParam('id', $id);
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

    private function id(string $fixture): int
    {
        $object = DataFixtureStorageManager::getStorage()->get($fixture);
        self::assertInstanceOf(AbstractModel::class, $object);
        $id = $object->getId();
        self::assertIsNumeric($id);

        return (int)$id;
    }
}
