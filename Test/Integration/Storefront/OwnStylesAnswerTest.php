<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuFrontend\Block\Menu;
use Hryvinskyi\MegaMenuFrontend\Model\Render\StylesAddress;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\AskedAddresses;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\LinkedStylesheet;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PanelShop as Shop;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Catalog\Test\Fixture\SelectAttribute as SelectAttributeFixture;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\View\LayoutFactory;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A menu's own stylesheet, asked through the application at the address its pages link: the rules of the menu as it
 * is written for the store view, for every visitor alike, as a stylesheet the page cache keeps under a tag of its
 * own and a browser keeps for good under the address that names its content; an address this installation did not
 * write, or a menu with nothing of its own to style, is not found
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true), Cache('full_page', true)]
class OwnStylesAnswerTest extends AbstractController
{
    use AskedAddresses;

    private const WHOLESALE = 2;
    private const SHOW_EMPTY_CATEGORIES = 'hryvinskyi_mega_menu/catalog/empty';

    /**
     * @return array<string, array{bool, array{'its accent': bool, 'an accent at all': int, 'the other menu': bool}}>
     */
    public static function menusOnOnePage(): array
    {
        return [
            'the menu with an accent' => [
                true,
                ['its accent' => true, 'an accent at all' => 1, 'the other menu' => false],
            ],
            'the menu without one' => [
                false,
                ['its accent' => false, 'an accent at all' => 0, 'the other menu' => false],
            ],
        ];
    }

    /**
     * @param array{'its accent': bool, 'an accent at all': int, 'the other menu': bool} $expected
     */
    #[DataProvider('menusOnOnePage')]
    public function testEachMenusStylesheetCarriesItsOwnAccentAndNothingOfAnotherMenus(
        bool $accented,
        array $expected
    ): void {
        $withAccent = Menus::inHeader('Styles accented', [
            Menus::with(Menus::item('i_accented', 'Accented'), ['ds' => ['bg' => '#1f3a2e']]),
        ], ['accent' => '#1f6f5c']);
        $withoutAccent = Menus::byHand('Styles plain', [
            Menus::with(Menus::item('i_boxed', 'Boxed'), ['ds' => ['bg' => '#f3eee6']]),
        ]);
        [$asked, $other] = $accented ? [$withAccent, $withoutAccent] : [$withoutAccent, $withAccent];

        $this->askUncached($this->addressOf($asked));

        $body = $this->answerBody();
        self::assertSame(
            ['its own part' => true, ...$expected],
            [
                'its own part' => str_contains($body, $accented ? '"i_accented"' : '"i_boxed"'),
                'its accent' => str_contains(
                    $body,
                    'nav[data-mm="' . $asked->getCode() . '"],nav[data-mm-bottom-of="' . $asked->getCode()
                        . '"]{--mm-hl:#1f6f5c;'
                ),
                'an accent at all' => substr_count($body, '--mm-hl:'),
                'the other menu' => str_contains($body, '"' . $other->getCode() . '"'),
            ]
        );
    }

    public function testTheStylesheetHoldsTheRulesOfEachPartWithADesignForEveryVisitorAsATaggedStylesheet(): void
    {
        $menu = Menus::inHeader('Styles answer', [
            Menus::dropdown(
                Menus::with(Menus::item('i_sale', 'Sale', Menus::toAddress('/mm-sale')), ['ds' => [
                    'c' => '#ffffff',
                    'bg' => '#a13a1c',
                ]]),
                [Menus::item('i_plain', 'Plain', Menus::toAddress('/mm-plain'))]
            ),
            Menus::with(
                Menus::item(
                    'i_trade',
                    'Trade',
                    null,
                    Menus::rule('customer_group', '()', (string)self::WHOLESALE)
                ),
                ['ds' => ['fs' => 16]]
            ),
        ]);

        $identifier = $this->askUncached($this->addressOf($menu));

        $body = $this->answerBody();
        self::assertSame(
            [
                'status' => 200,
                'a stylesheet' => 'text/css; charset=utf-8',
                'the item\'s rules under its part' => true,
                'rules of the dropdown item without a design' => false,
                'the rules of an item a rule hides from this visitor' => true,
                'a page around it' => false,
                'the stylesheet\'s tag' => true,
                'the tag of the menu\'s pages' => false,
                'kept by the page cache' => true,
                'kept by a browser' => 'immutable, max-age=31536000, public',
                'indexed by search engines' => 'noindex',
            ],
            [
                'status' => $this->answer()->getHttpResponseCode(),
                'a stylesheet' => $this->answerHeader('Content-Type'),
                'the item\'s rules under its part' => str_contains(
                    $body,
                    'nav[data-mm="' . $menu->getCode() . '"] [data-mm-part="i_sale"]>.mm__link{'
                ),
                'rules of the dropdown item without a design' => str_contains($body, 'i_plain'),
                'the rules of an item a rule hides from this visitor' => str_contains(
                    $body,
                    '[data-mm-part="i_trade"]'
                ),
                'a page around it' => str_contains($body, '<'),
                'the stylesheet\'s tag' => in_array(Menus::tags()->ofStyles($menu->getId()), $this->answerTags(), true),
                'the tag of the menu\'s pages' => in_array(
                    Menus::tags()->ofMenu($menu->getId()),
                    $this->answerTags(),
                    true
                ),
                'kept by the page cache' => $this->isCached($identifier),
                'kept by a browser' => $this->answerHeader('Cache-Control'),
                'indexed by search engines' => $this->answerHeader('X-Robots-Tag'),
            ]
        );
    }

    public function testAnAddressOfStylesOfBeforeAnswersWithTheStylesOfNowAndIsNotKeptForGood(): void
    {
        $menu = Menus::inHeader('Styles of before', [
            Menus::with(Menus::item('i_sale', 'Sale'), ['ds' => ['bg' => '#a13a1c']]),
        ]);

        $this->askUncached(Menus::get(StylesAddress::class)->urlOf($menu->getCode(), sha1('styles of before')));

        self::assertSame(
            ['status' => 200, 'the styles of now' => true, 'kept for good' => false],
            [
                'status' => $this->answer()->getHttpResponseCode(),
                'the styles of now' => str_contains($this->answerBody(), '#a13a1c'),
                'kept for good' => str_contains($this->answerHeader('Cache-Control'), 'immutable'),
            ]
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function refusals(): array
    {
        return [
            'an address whose signature was altered' => ['altered'],
            'a menu with nothing of its own to style' => ['nothing to style'],
            'an identifier no menu has' => ['no such menu'],
        ];
    }

    #[DataProvider('refusals')]
    public function testAnAddressThatNamesNoStylesheetIsNotFoundAndNotKept(string $refusal): void
    {
        $styled = Menus::inHeader('Styles refused', [
            Menus::with(Menus::item('i_sale', 'Sale'), ['ds' => ['bg' => '#a13a1c']]),
        ]);
        $unstyled = Menus::byHand('Styles nothing', [Menus::item('i_plain', 'Plain')]);
        $address = match ($refusal) {
            'altered' => $this->altered($this->addressOf($styled)),
            'nothing to style' => Menus::get(StylesAddress::class)->urlOf($unstyled->getCode(), sha1('')),
            default => Menus::get(StylesAddress::class)->urlOf('no-such-menu', sha1('')),
        };

        $identifier = $this->askUncached($address);

        self::assertSame(
            ['status' => 404, 'a body' => '', 'kept by the page cache' => false],
            [
                'status' => $this->answer()->getHttpResponseCode(),
                'a body' => $this->answerBody(),
                'kept by the page cache' => $this->isCached($identifier),
            ]
        );
    }

    #[
        Config(self::SHOW_EMPTY_CATEGORIES, 'show'),
        DataFixture(
            SelectAttributeFixture::class,
            ['attribute_code' => 'mm_styles_colour', 'is_filterable' => true],
            as: 'colour'
        ),
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-styles-bags'], as: 'bags'),
        DataFixture(
            ProductFixture::class,
            ['category_ids' => ['$bags.id$'], 'mm_styles_colour' => '$colour.option_1$'],
            as: 'tote'
        ),
    ]
    public function testAFiltersSwatchTakesItsColourFromTheStylesheetByTheKeyThePanelPrints(): void
    {
        $this->colourSwatch(Shop::number('colour', 'option_1'), '#cc0000');
        Menus::get(EavConfig::class)->clear();
        Shop::ready([Shop::id('bags')], [Shop::id('tote')]);
        $menu = Menus::inHeader('Styles swatches', [
            Menus::mega(Menus::item('i_bags', 'Bags'), [
                Menus::column('c_one', 4, [
                    Menus::block('b_colour', 'filter', [
                        'attr' => 'mm_styles_colour',
                        'show' => 'swatches',
                        'cat' => Menus::toCategory(Shop::id('bags')),
                    ]),
                ]),
            ]),
        ]);
        $panel = $this->printed();
        preg_match_all('/<span class="mm__swatch"[^>]*>/', $panel, $swatches);
        preg_match('/data-mm-swatch="([^"]+)"/', $swatches[0][0] ?? '', $printed);

        $this->askUncached($this->addressOf($menu));

        preg_match(
            '/\[data-mm-part="b_colour"\] \.mm__swatch\[data-mm-swatch="([^"]+)"\]\{background-color:#cc0000\}/',
            $this->answerBody(),
            $styled
        );
        self::assertSame(
            [
                'swatches printed' => 1,
                'printed with a colour of their own' => 0,
                'the colour, under the key the panel prints, within its block' => true,
            ],
            [
                'swatches printed' => count($swatches[0]),
                'printed with a colour of their own' => substr_count(implode('', $swatches[0]), 'style='),
                'the colour, under the key the panel prints, within its block' => isset($printed[1], $styled[1])
                    && $this->cssUnescaped($styled[1]) === html_entity_decode($printed[1], ENT_QUOTES | ENT_HTML5),
            ]
        );
    }

    /**
     * The address of a menu's own stylesheet, as its pages link it
     *
     * @param MenuInterface $menu
     * @return string
     */
    private function addressOf(MenuInterface $menu): string
    {
        return LinkedStylesheet::addressFor($menu);
    }

    /**
     * The text a quoted CSS value stands for, its escapes read as a browser reads them
     *
     * @param string $value
     * @return string
     */
    private function cssUnescaped(string $value): string
    {
        return (string)preg_replace_callback(
            '/\\\\([0-9a-fA-F]{1,6}) ?|\\\\(.)/u',
            static fn (array $escape): string => $escape[1] !== null
                ? mb_chr((int)hexdec($escape[1]))
                : (string)$escape[2],
            $value,
            -1,
            $count,
            PREG_UNMATCHED_AS_NULL
        );
    }

    /**
     * The same address with the last character of its signature changed
     *
     * @param string $url
     * @return string
     */
    private function altered(string $url): string
    {
        parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
        $signature = is_string($query['sig'] ?? null) ? $query['sig'] : '';
        $query['sig'] = substr($signature, 0, -1) . (str_ends_with($signature, '0') ? '1' : '0');

        return (string)parse_url($url, PHP_URL_PATH) . '?' . http_build_query($query);
    }

    /**
     * Print the header's menu with a new block, as a new request does
     */
    private function printed(): string
    {
        Menus::newRequest();
        $block = Menus::get(LayoutFactory::class)->create()->createBlock(Menu::class);
        self::assertInstanceOf(Menu::class, $block);

        return $block->toHtml();
    }

    /**
     * Give an option of an attribute a colour swatch, as the admin's swatch editor stores one
     */
    private function colourSwatch(int $optionId, string $colour): void
    {
        $resource = Menus::get(ResourceConnection::class);
        $resource->getConnection()->insert(
            $resource->getTableName('eav_attribute_option_swatch'),
            ['option_id' => $optionId, 'store_id' => 0, 'type' => 1, 'value' => $colour]
        );
    }
}
