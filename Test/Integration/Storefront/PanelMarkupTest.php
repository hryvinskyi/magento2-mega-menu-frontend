<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuLoadingInterface;
use Hryvinskyi\MegaMenuFrontend\Block\Menu;
use Hryvinskyi\MegaMenuFrontend\Model\Render\BlockRenderers;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PanelShop as Shop;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PrintedNav;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\TrialFamily;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Catalog\Test\Fixture\SelectAttribute as SelectAttributeFixture;
use Magento\Cms\Test\Fixture\Block as CmsBlockFixture;
use Magento\Framework\App\Cache\Type\Block as BlockCache;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * Panels and tabbed submenus as printed from written menus: the grid named with the store view's breakpoints, the
 * tabs and their panels, each kind of block with its heading, and pictures that wait for their panel
 */
#[
    AppArea('frontend'),
    DbIsolation(true),
]
class PanelMarkupTest extends TestCase
{
    private const SHOW_EMPTY_CATEGORIES = 'hryvinskyi_mega_menu/catalog/empty';
    private const PANEL_PICTURES = '//*[@data-mm-panel]//img';
    /**
     * A heading typed with markup characters: it is a person's words, and arrives as text
     */
    private const TYPED_MARKUP = '<b>more</b>';

    protected function setUp(): void
    {
        Menus::get(CacheInterface::class)->clean([BlockCache::CACHE_TAG]);
    }

    protected function tearDown(): void
    {
        Menus::get(CacheInterface::class)->clean([BlockCache::CACHE_TAG]);
        Shop::removePictures();
    }

    #[AppIsolation(true)]
    public function testAColumnCarriesItsWidthsAndTheScreensItIsNotShownOnNamedWithTheThemesBreakpoints(): void
    {
        TrialFamily::install(['m' => 0, 'l' => 1024, 'xl' => 1440], 'l');
        Menus::inHeader('Panel grid', [
            Menus::mega(Menus::item('i_bags', 'Bags', Menus::toAddress('/mm-bags')), [
                Menus::column('c_narrow', 3, [$this->careLinks('b_care')], [
                    'bw' => [TrialFamily::CODE => ['l' => 4], 'other' => ['l' => 6]],
                    'hide' => [TrialFamily::CODE => ['xl' => true], 'other' => ['m' => true]],
                ]),
            ]),
        ]);

        $nav = $this->printed();

        self::assertSame(
            ['mm__col', 'mm-w-3', 'mm-w-l-4', 'mm-hide-xl'],
            PrintedNav::classes($nav->one('.//*[@data-mm-key="c_narrow"]', $nav->item('i_bags')))
        );
    }

    #[
        DataFixture(CategoryFixture::class, ['name' => 'Women', 'url_key' => 'mm-panel-women'], as: 'women'),
        DataFixture(
            CategoryFixture::class,
            ['name' => 'Tops', 'url_key' => 'mm-panel-tops', 'parent_id' => '$women.id$'],
            as: 'tops'
        ),
        DataFixture(
            CategoryFixture::class,
            ['name' => 'Skirts', 'url_key' => 'mm-panel-skirts', 'parent_id' => '$women.id$'],
            as: 'skirts'
        ),
        DataFixture(ProductFixture::class, ['category_ids' => ['$tops.id$']], as: 'tee'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$tops.id$']], as: 'shirt'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$skirts.id$']], as: 'skirt'),
    ]
    public function testATabbedSubmenuIsAListOfTabsWithTheirCountsAndOnePanelPerTabTheFirstOneOpen(): void
    {
        Shop::ready(
            [Shop::id('women'), Shop::id('tops'), Shop::id('skirts')],
            [Shop::id('tee'), Shop::id('shirt'), Shop::id('skirt')]
        );
        Menus::inHeader('Panel tabs', [
            Menus::tabs(
                Menus::item('i_women', 'Women', Menus::toCategory(Shop::id('women'))),
                Shop::id('women'),
                [Menus::column('c_tab', 12, [$this->careLinks('b_care')])]
            ),
        ]);

        $nav = $this->printed();
        $item = $nav->item('i_women');
        $tabs = $nav->all('.//*[@role="tablist"]//a[@role="tab"]', $item);
        $panels = $nav->all('.//*[@role="tabpanel"]', $item);
        $described = [];
        foreach ($tabs as $tab) {
            $panel = $nav->byId($tab->getAttribute('aria-controls'));
            $described[] = [
                'title' => trim((string)$tab->firstChild?->textContent),
                'count' => trim($nav->one('.//*[' . PrintedNav::hasClass('mm__count') . ']', $tab)->textContent),
                'leads to its category' => str_contains($tab->getAttribute('href'), 'mm-panel-'),
                'selected' => $tab->getAttribute('aria-selected'),
                'its panel names it' => $panel?->getAttribute('aria-labelledby') === $tab->getAttribute('id'),
                'its panel is hidden' => $panel?->hasAttribute('hidden'),
                'its panel holds the columns' => $panel !== null
                    && $nav->has('.//*[@data-mm-part="c_tab"]', $panel),
            ];
        }

        self::assertSame(
            [
                'tabs' => [
                    [
                        'title' => 'Tops',
                        'count' => '2',
                        'leads to its category' => true,
                        'selected' => 'true',
                        'its panel names it' => true,
                        'its panel is hidden' => false,
                        'its panel holds the columns' => true,
                    ],
                    [
                        'title' => 'Skirts',
                        'count' => '1',
                        'leads to its category' => true,
                        'selected' => 'false',
                        'its panel names it' => true,
                        'its panel is hidden' => true,
                        'its panel holds the columns' => true,
                    ],
                ],
                'tab panels' => 2,
                'the panel is a tabbed one' => true,
            ],
            [
                'tabs' => $described,
                'tab panels' => count($panels),
                'the panel is a tabbed one' => in_array(
                    'mm__panel--tabs',
                    PrintedNav::classes($nav->one('.//*[@data-mm-panel]', $item)),
                    true
                ),
            ]
        );
    }

    #[
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-panel-pictures'], as: 'bags'),
        DataFixture(ProductFixture::class, ['category_ids' => ['$bags.id$']], as: 'tote'),
    ]
    public function testPicturesOfAPanelWaitForItToOpenUnderOneSettingAndLoadWithThePageUnderTheOther(): void
    {
        Shop::ready([Shop::id('bags')], [Shop::id('tote')]);
        Menus::inHeader('Panel pictures', [
            Menus::mega(Menus::item('i_bags', 'Bags', Menus::toCategory(Shop::id('bags'))), [
                Menus::column('c_new', 8, [Menus::block('b_new', 'products', [
                    'src' => 'new',
                    'cat' => Menus::toCategory(Shop::id('bags')),
                    'n' => 2,
                ])]),
                Menus::column('c_banner', 4, [$this->banner('b_summer', null)]),
            ]),
        ]);

        $whenOpened = $this->picturesPrintedWith('open');
        $withThePage = $this->picturesPrintedWith('page');

        self::assertSame(
            [
                'when the panel first opens' => [
                    ['loading' => 'lazy', 'sized' => true, 'decoding' => 'async'],
                    ['loading' => 'lazy', 'sized' => true, 'decoding' => 'async'],
                ],
                'with the page' => [
                    ['loading' => '', 'sized' => true, 'decoding' => 'async'],
                    ['loading' => '', 'sized' => true, 'decoding' => 'async'],
                ],
            ],
            ['when the panel first opens' => $whenOpened, 'with the page' => $withThePage]
        );
    }

    #[
        DataFixture(
            CmsBlockFixture::class,
            [
                'identifier' => 'mm-panel-help',
                'content' => '<p class="mm-test-help">Ask <a href="{{store url=\'contact\'}}">us</a></p>',
            ],
            as: 'help'
        ),
    ]
    public function testACmsBlockInAPanelIsPrintedAsTheShopRendersItsContent(): void
    {
        Menus::inHeader('Panel CMS', [
            Menus::mega(Menus::item('i_help', 'Help', Menus::toAddress('/mm-help')), [
                Menus::column('c_help', 12, [Menus::block('b_help', 'cms', ['ident' => 'mm-panel-help'])]),
            ]),
        ]);

        $nav = $this->printed();
        $block = $nav->one('.//*[@data-mm-part="b_help"]', $nav->item('i_help'));
        $link = $nav->one('.//p[@class="mm-test-help"]/a', $block);

        self::assertSame(
            ['the address the directive names' => true, 'directives left' => false],
            [
                'the address the directive names' => preg_match(
                    '#^https?://[^{]+/contact/?$#',
                    $link->getAttribute('href')
                ) === 1,
                'directives left' => str_contains($block->textContent . $link->getAttribute('href'), '{{'),
            ]
        );
    }

    #[
        Config(self::SHOW_EMPTY_CATEGORIES, 'show'),
        DataFixture(
            SelectAttributeFixture::class,
            ['attribute_code' => 'mm_panel_colour', 'is_filterable' => true],
            as: 'colour'
        ),
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-panel-kinds'], as: 'bags'),
        DataFixture(
            CategoryFixture::class,
            ['name' => 'Totes', 'url_key' => 'mm-panel-kinds-totes', 'parent_id' => '$bags.id$'],
            as: 'totes'
        ),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$bags.id$', '$totes.id$'], 'mm_panel_colour' => '$colour.option_1$'],
            as: 'tote'
        ),
        DataFixture(CmsBlockFixture::class, ['identifier' => 'mm-panel-kinds'], as: 'help'),
    ]
    public function testAPanelPrintsEachOfTheSixKindsOfBlockWithItsHeading(): void
    {
        Shop::ready([Shop::id('bags'), Shop::id('totes')], [Shop::id('tote')]);
        $bags = Menus::toCategory(Shop::id('bags'));
        Menus::inHeader('Panel kinds', [
            Menus::mega(Menus::item('i_bags', 'Bags', $bags), [
                Menus::column('c_one', 3, [
                    Menus::block('b_cats', 'cats', [
                        't' => ['*' => 'Shop ' . self::TYPED_MARKUP],
                        'root' => $bags,
                        'count' => true,
                    ]),
                    $this->careLinks('b_links'),
                ]),
                Menus::column('c_two', 3, [
                    Menus::block('b_filter', 'filter', [
                        't' => ['*' => 'By ' . self::TYPED_MARKUP],
                        'attr' => 'mm_panel_colour',
                        'cat' => $bags,
                        'count' => true,
                    ]),
                    Menus::block(
                        'b_new',
                        'products',
                        [
                            't' => ['*' => 'New ' . self::TYPED_MARKUP],
                            'src' => 'new',
                            'cat' => $bags,
                            'n' => 1,
                        ]
                    ),
                ]),
                Menus::column('c_three', 6, [
                    $this->banner('b_banner', null),
                    Menus::block('b_help', 'cms', [
                        't' => ['*' => 'Help ' . self::TYPED_MARKUP],
                        'ident' => 'mm-panel-kinds',
                    ]),
                ]),
            ]),
        ]);

        $nav = $this->printed();
        $blocks = [];
        $insideHeadings = 0;
        foreach ($nav->all('.//*[' . PrintedNav::hasClass('mm__block') . ']', $nav->item('i_bags')) as $block) {
            $heading = $nav->all('.//*[' . PrintedNav::hasClass('mm__title') . ']', $block);
            $blocks[$block->getAttribute('data-mm-part')] = [
                PrintedNav::classes($block),
                $heading === [] ? '' : trim($heading[0]->textContent),
            ];
            $insideHeadings += $heading === [] ? 0 : count($nav->all('.//*', $heading[0]));
        }

        self::assertSame(
            [
                'blocks' => [
                    'b_cats' => [['mm__block', 'mm__block--cats'], 'Shop ' . self::TYPED_MARKUP],
                    'b_links' => [['mm__block', 'mm__block--links'], 'Looking after it'],
                    'b_filter' => [['mm__block', 'mm__block--filter'], 'By ' . self::TYPED_MARKUP],
                    'b_new' => [['mm__block', 'mm__block--products'], 'New ' . self::TYPED_MARKUP],
                    'b_banner' => [['mm__block', 'mm__block--banner'], ''],
                    'b_help' => [['mm__block', 'mm__block--cms'], 'Help ' . self::TYPED_MARKUP],
                ],
                'elements inside a heading' => 0,
            ],
            ['blocks' => $blocks, 'elements inside a heading' => $insideHeadings]
        );
    }

    #[
        AppIsolation(true),
        DataFixture(CmsBlockFixture::class, ['identifier' => 'mm-panel-unprinted'], as: 'help'),
    ]
    public function testABlockOfAKindNoRendererPrintsLeavesNothingInThePanel(): void
    {
        $this->withBlockRenderersOf('links');
        Menus::inHeader('Panel unprinted kind', [
            Menus::mega(Menus::item('i_help', 'Help', Menus::toAddress('/mm-help')), [
                Menus::column('c_help', 12, [
                    $this->careLinks('b_links'),
                    Menus::block('b_help', 'cms', ['t' => ['*' => 'Unprinted'], 'ident' => 'mm-panel-unprinted']),
                ]),
            ]),
        ]);

        $nav = $this->printed();
        $column = $nav->one('.//*[@data-mm-part="c_help"]', $nav->item('i_help'));

        self::assertSame(
            ['blocks' => ['b_links'], 'the heading of the unprinted block' => false],
            [
                'blocks' => array_map(
                    static fn (\DOMElement $block): string => $block->getAttribute('data-mm-part'),
                    $nav->all('./*', $column)
                ),
                'the heading of the unprinted block' => str_contains($column->textContent, 'Unprinted'),
            ]
        );
    }

    public function testABannerWithALinkIsALinkAndOneWithoutIsAPlainBoxEachWithItsToneAndTexts(): void
    {
        Menus::inHeader('Panel banners', [
            Menus::mega(Menus::item('i_sale', 'Sale', Menus::toAddress('/mm-sale')), [
                Menus::column('c_banners', 12, [
                    $this->banner('b_linked', Menus::toAddress('/mm-summer')),
                    $this->banner('b_plain', null),
                ]),
            ]),
        ]);

        $nav = $this->printed();
        $item = $nav->item('i_sale');

        $heading = 'Summer ' . self::TYPED_MARKUP;

        self::assertSame(
            [
                'b_linked' => ['a', true, ['mm__banner', 'mm__banner--light'], $heading, 'Up to 40%', 'Shop now'],
                'b_plain' => ['div', false, ['mm__banner', 'mm__banner--light'], $heading, 'Up to 40%', 'Shop now'],
            ],
            [
                'b_linked' => $this->describedBanner($nav, $item, 'b_linked'),
                'b_plain' => $this->describedBanner($nav, $item, 'b_plain'),
            ]
        );
    }

    /**
     * The element of a banner, whether it leads somewhere, its classes and its texts
     *
     * @return list<mixed>
     */
    private function describedBanner(PrintedNav $nav, \DOMElement $item, string $part): array
    {
        $block = $nav->one(sprintf('.//*[@data-mm-part="%s"]', $part), $item);
        $banner = $nav->one('./*[' . PrintedNav::hasClass('mm__banner') . ']', $block);
        $text = fn (string $class): string => trim(
            $nav->one('.//*[' . PrintedNav::hasClass($class) . ']', $banner)->textContent
        );

        return [
            $banner->tagName,
            str_ends_with($banner->getAttribute('href'), '/mm-summer'),
            PrintedNav::classes($banner),
            $text('mm__heading'),
            $text('mm__kicker'),
            $text('mm__cta'),
        ];
    }

    /**
     * The loading, size and decoding of every picture of a panel, printed with "Pictures in a Panel" set so
     *
     * @return list<array{loading: string, sized: bool, decoding: string}>
     */
    private function picturesPrintedWith(string $setting): array
    {
        $config = Menus::get(MutableScopeConfigInterface::class);
        $path = MenuLoadingInterface::XML_PATH_PICTURES;
        $config->setValue($path, $setting, ScopeInterface::SCOPE_STORE, 'default');
        try {
            $nav = $this->printed();
        } finally {
            $config->setValue($path, 'open', ScopeInterface::SCOPE_STORE, 'default');
        }

        return array_map(
            static fn (\DOMElement $picture): array => [
                'loading' => $picture->getAttribute('loading'),
                'sized' => (int)$picture->getAttribute('width') > 0 && (int)$picture->getAttribute('height') > 0,
                'decoding' => $picture->getAttribute('decoding'),
            ],
            $nav->all(self::PANEL_PICTURES)
        );
    }

    /**
     * A banner over a picture made for the test, light, with its texts
     *
     * @param array<string, mixed>|null $link Null for a banner that leads nowhere
     * @return array<string, mixed>
     */
    private function banner(string $id, ?array $link): array
    {
        return Menus::block($id, 'banner', [
            'img' => ['file' => Shop::picture(600, 300), 'w' => 300, 'h' => 150],
            'alt' => ['*' => 'A beach'],
            'kicker' => ['*' => 'Up to 40%'],
            't' => ['*' => 'Summer ' . self::TYPED_MARKUP],
            'cta' => ['*' => 'Shop now'],
            'link' => $link ?? ['k' => 'none'],
            'tone' => 'light',
        ]);
    }

    /**
     * A links block with a heading and one link
     *
     * @return array<string, mixed>
     */
    private function careLinks(string $id): array
    {
        return Menus::links($id, 'Looking after it', [
            Menus::link('l_' . $id, 'Care guide', Menus::toAddress('/mm-care')),
        ]);
    }

    /**
     * Leave every kind of block but one without a renderer for the rest of the test
     */
    private function withBlockRenderersOf(string $kind): void
    {
        $renderer = Menus::get(BlockRenderers::class)->get($kind);
        self::assertNotNull($renderer, 'The kind has a renderer.');
        $objects = Bootstrap::getObjectManager();
        self::assertInstanceOf(ObjectManager::class, $objects);
        $objects->removeSharedInstance(BlockRenderers::class);
        $objects->addSharedInstance(
            Menus::create(BlockRenderers::class, ['renderers' => [$kind => $renderer]]),
            BlockRenderers::class
        );
    }

    /**
     * Print the header's menu with a new block, as a new request does
     */
    private function printed(): PrintedNav
    {
        Menus::newRequest();
        $block = Menus::get(LayoutInterface::class)->createBlock(Menu::class);
        self::assertInstanceOf(Menu::class, $block);

        return PrintedNav::of($block->toHtml());
    }
}
