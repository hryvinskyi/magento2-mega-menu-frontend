<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenu\Model\Storefront\Contrast;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuOwnStyles;
use Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles\BlockStyles;
use Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles\ColumnStyles;
use Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles\CssRules;
use Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles\DesignValues;
use Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles\EntryStyles;
use Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles\Surfaces;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A menu's own stylesheet: its accent, the own design of every part wherever the part stands, and the colours of its
 * filters' swatches, each rule scoped to the menu and to the part, so it never reaches a part inside another; values
 * outside the checked sets are never printed, and text a part did not colour reads on the background behind it
 */
class MenuOwnStylesTest extends TestCase
{
    private const CODE = 'main';
    /** The menu's `nav` and its bottom bar, which stands apart from it */
    private const MENU = 'nav[data-mm="' . self::CODE . '"],nav[data-mm-bottom-of="' . self::CODE . '"]';
    private const INK = '#333333';
    private const DARK = '#1f3a2e';
    private const DARKER_ON_HOVER = '#2c5443';
    private const LIGHT = '#f3eee6';
    private const TITLE = '>.mm__link';
    private const HOVER = 'hover';
    private const PANEL = '>.mm__panel';
    private const PANEL_COLUMNS = '>.mm__panel .mm__cols';
    private const HEADING = '>.mm__title';
    private const LINKS = ' :is(.mm__links,.mm__tiles) .mm__link';
    private const LINKS_HOVER = 'links hover';
    private const BOX = [
        '--mm-box-self:center',
        '--mm-box-py:8px',
        '--mm-open-mark:0 0 0 2px currentColor',
    ];
    private const TURNS_LIGHT = [
        '--mm-ground:' . self::DARK,
        '--mm-ink:#ffffff',
        '--mm-line:rgba(255,255,255,.24)',
        '--mm-soft:#d8d2c8',
        'color:#ffffff',
    ];
    private const RETURNS_TO_THE_THEME = [
        '--mm-ground:var(--mm-panel-bg)',
        '--mm-ink:var(--mm-theme-ink)',
        '--mm-line:var(--mm-theme-line)',
        '--mm-soft:var(--mm-theme-soft)',
        'color:var(--mm-theme-ink)',
    ];

    /**
     * @return array<string, array{array<string, mixed>, bool, array<string, list<string>>}>
     */
    public static function barItems(): array
    {
        return [
            'its own colours, which make a box with a ring when its submenu is open' => [
                ['c' => '#ffe08a', 'ch' => '#ffffff', 'bg' => self::DARK, 'bgh' => self::DARKER_ON_HOVER],
                false,
                [
                    self::TITLE => [
                        ...self::BOX,
                        '--mm-box-px:12px',
                        'background-color:' . self::DARK,
                        'color:#ffe08a',
                    ],
                    self::HOVER => ['background-color:' . self::DARKER_ON_HOVER, 'color:#ffffff'],
                ],
            ],
            'a colour of its own, which the control beside its title takes too' => [
                ['c' => '#ffe08a'],
                false,
                ['' => ['--mm-item-ink:#ffe08a'], self::TITLE => ['color:#ffe08a']],
            ],
            'a background on hover alone, which makes a box and turns un-coloured text light on hover' => [
                ['bgh' => self::DARKER_ON_HOVER, 'r' => 999],
                false,
                [
                    self::TITLE => [...self::BOX, '--mm-box-px:12px', 'border-radius:999px'],
                    self::HOVER => ['background-color:' . self::DARKER_ON_HOVER, 'color:#ffffff'],
                ],
            ],
            'un-coloured text on a dark background, which turns light' => [
                ['bg' => self::DARK],
                false,
                [self::TITLE => [...self::BOX, '--mm-box-px:12px', 'background-color:' . self::DARK, 'color:#ffffff']],
            ],
            'a highlighted item on a dark background, which keeps the accent' => [
                ['bg' => self::DARK],
                true,
                [self::TITLE => [...self::BOX, '--mm-box-px:12px', 'background-color:' . self::DARK]],
            ],
            'a box with padding and corners of its own, its text in the ink' => [
                ['bg' => self::LIGHT, 'px' => 24, 'r' => 6],
                false,
                [
                    self::TITLE => [
                        ...self::BOX,
                        '--mm-box-px:24px',
                        'background-color:' . self::LIGHT,
                        'border-radius:6px',
                        'color:' . self::INK,
                    ],
                ],
            ],
            'size, weight and capitals' => [
                ['fs' => 16, 'fw' => 700, 'tt' => 'caps'],
                false,
                [
                    self::TITLE => [
                        'font-size:16px',
                        'font-weight:700',
                        'letter-spacing:.09em',
                        'text-transform:uppercase',
                    ],
                ],
            ],
            'letters as typed' => [
                ['tt' => 'typed'],
                false,
                [self::TITLE => ['letter-spacing:.01em', 'text-transform:none']],
            ],
            'padding at the sides without a background' => [
                ['px' => 8],
                false,
                [self::TITLE => ['--mm-box-px:8px']],
            ],
            'corners without a background, which show nothing' => [['r' => 6], false, []],
            'values outside the checked sets' => [
                [
                    'c' => 'red',
                    'ch' => '#fff',
                    'bg' => '#12345',
                    'bgh' => 'url(x)',
                    'fs' => 17,
                    'fw' => 'bold',
                    'tt' => 'small',
                    'px' => 5,
                    'r' => 20,
                ],
                false,
                [],
            ],
        ];
    }

    /**
     * @param array<string, int|bool|string|array<string, int|bool|string>> $values
     * @param array<string, list<string>> $expected
     */
    #[DataProvider('barItems')]
    public function testAnItemOfTheBarTakesItsOwnDesignOnItsTitle(
        array $values,
        bool $highlighted,
        array $expected
    ): void {
        $menu = $this->menuOf([$this->entry('i_sale', $values, null, $highlighted)]);

        self::assertSame($this->expected('i_sale', $expected), $this->rulesOf($this->styles()->of($menu, null)));
    }

    public function testAnItemOfADropdownTakesItsPaddingAndCornersOnItsTitleRatherThanAsABox(): void
    {
        $menu = $this->menuOf([
            $this->entry('i_top', [], $this->written()->dropdown([
                $this->entry('i_drop', ['bg' => self::LIGHT, 'px' => 24, 'r' => 6]),
            ])),
        ]);

        self::assertSame(
            $this->expected('i_drop', [
                self::TITLE => [
                    'background-color:' . self::LIGHT,
                    'border-radius:6px',
                    'color:' . self::INK,
                    'padding-inline:24px',
                ],
            ]),
            $this->rulesOf($this->styles()->of($menu, null))
        );
    }

    /**
     * @return array<string, array{string|null, string}>
     */
    public static function inks(): array
    {
        return [
            "the store view's family's ink" => ['#1a1a1a', '#1a1a1a'],
            'the ink of the menu without a family' => [null, self::INK],
        ];
    }

    #[DataProvider('inks')]
    public function testTheInkUnColouredTextTakesOnALightBackgroundIsTheStoreViewsFamilys(
        ?string $familyInk,
        string $ink
    ): void {
        $family = $familyInk === null ? null : $this->createConfiguredStub(ThemeFamilyInterface::class, [
            'getColours' => [
                'ink' => $familyInk,
                'bar' => '#ffffff',
                'panel' => '#ffffff',
                'soft' => '#6d6d6d',
                'accent' => '#c4281c',
            ],
        ]);
        $menu = $this->menuOf([$this->entry('i_sale', ['bg' => self::LIGHT])]);

        $rules = $this->rulesOf($this->styles()->of($menu, $family));

        self::assertContains('color:' . $ink, $rules[$this->selector('i_sale', self::TITLE)] ?? []);
    }

    /**
     * @return array<string, array{string, array<string, mixed>, array<string, list<string>>}>
     */
    public static function panels(): array
    {
        return [
            'the panel of a panel, dark, with space at its sides and between its columns' => [
                'panel',
                ['panel' => ['bg' => self::DARK, 'px' => 24, 'gap' => 16]],
                [
                    self::PANEL => [
                        ...self::TURNS_LIGHT,
                        '--mm-panel-px:24px',
                        'background-color:' . self::DARK,
                    ],
                    self::PANEL_COLUMNS => ['column-gap:16px'],
                ],
            ],
            'a panel that takes no space at its sides' => [
                'panel',
                ['panel' => ['px' => 0]],
                [self::PANEL => ['--mm-panel-px:0px']],
            ],
            'the panel of tabs' => ['tabs', ['panel' => ['gap' => 16]], [self::PANEL_COLUMNS => ['column-gap:16px']]],
            'the panel of a dropdown, which takes none of it' => ['dropdown', ['panel' => ['bg' => self::DARK]], []],
        ];
    }

    /**
     * @param array<string, int|bool|string|array<string, int|bool|string>> $values
     * @param array<string, list<string>> $expected
     */
    #[DataProvider('panels')]
    public function testAnItemOfTheBarStylesThePanelOfAPanelOrOfTabs(
        string $submenu,
        array $values,
        array $expected
    ): void {
        $written = $this->written();
        $columns = [$this->column('c_plain', [], [])];
        $menu = $this->menuOf([
            $this->entry('i_top', $values, match ($submenu) {
                'panel' => $written->panel($columns),
                'tabs' => $written->tabs([$written->tab('t_one', 't_one', 'One', null, null, $columns)]),
                default => $written->dropdown([$this->entry('i_drop', [])]),
            }),
        ]);

        self::assertSame($this->expected('i_top', $expected), $this->rulesOf($this->styles()->of($menu, null)));
    }

    /**
     * @return array<string, array{array<string, mixed>, list<string>}>
     */
    public static function columns(): array
    {
        return [
            'a light background, padding, space between its blocks, round corners and a line' => [
                ['bg' => self::LIGHT, 'px' => 16, 'py' => 16, 'gap' => 12, 'r' => 16, 'line' => true],
                [
                    'background-color:' . self::LIGHT,
                    'border-inline-start:1px solid var(--mm-line)',
                    'border-radius:16px',
                    'gap:12px',
                    'padding:16px 16px',
                ],
            ],
            'corners rounder than a box takes' => [['r' => 999], ['border-radius:24px']],
            'a line with no padding of its own' => [
                ['line' => true],
                ['border-inline-start:1px solid var(--mm-line)', 'padding-inline-start:24px'],
            ],
            'a dark background, on which un-coloured text turns light' => [
                ['bg' => self::DARK],
                ['background-color:' . self::DARK, ...self::TURNS_LIGHT],
            ],
        ];
    }

    /**
     * @param array<string, int|bool|string|array<string, int|bool|string>> $values
     * @param list<string> $declarations
     */
    #[DataProvider('columns')]
    public function testAColumnTakesItsOwnDesignOnItself(array $values, array $declarations): void
    {
        $menu = $this->menuOf([$this->entry('i_top', [], $this->written()->panel([
            $this->column('c_one', $values, []),
        ]))]);

        self::assertSame(
            $this->expected('c_one', ['' => $declarations]),
            $this->rulesOf($this->styles()->of($menu, null))
        );
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, list<string>>}>
     */
    public static function blocks(): array
    {
        return [
            'its heading and its links' => [
                [
                    'h' => ['c' => '#a13a1c', 'fs' => 13, 'fw' => 600, 'tt' => 'typed'],
                    'l' => ['c' => self::INK, 'ch' => '#a13a1c', 'fs' => 15],
                ],
                [
                    self::HEADING => [
                        'color:#a13a1c',
                        'font-size:13px',
                        'font-weight:600',
                        'letter-spacing:.01em',
                        'text-transform:none',
                    ],
                    self::LINKS => ['color:' . self::INK, 'font-size:15px'],
                    '>.mm__more' => ['color:' . self::INK],
                    self::LINKS_HOVER => ['color:#a13a1c'],
                ],
            ],
            'a box with a light background, padding, soft corners and a line' => [
                ['bg' => self::LIGHT, 'px' => 12, 'py' => 12, 'r' => 6, 'line' => true],
                [
                    '' => [
                        'background-color:' . self::LIGHT,
                        'border-radius:6px',
                        'border-top:1px solid var(--mm-line)',
                        'padding:12px 12px',
                    ],
                ],
            ],
            'a line with no padding of its own' => [
                ['line' => true],
                ['' => ['border-top:1px solid var(--mm-line)', 'padding-top:18px']],
            ],
            'corners rounder than a box takes' => [['r' => 999], ['' => ['border-radius:24px']]],
        ];
    }

    /**
     * @param array<string, int|bool|string|array<string, int|bool|string>> $values
     * @param array<string, list<string>> $expected
     */
    #[DataProvider('blocks')]
    public function testABlockTakesItsOwnDesignOnItsBoxItsHeadingAndItsLinks(array $values, array $expected): void
    {
        $menu = $this->menuOf([$this->entry('i_top', [], $this->written()->panel([
            $this->column('c_plain', [], [$this->block('b_one', $values)]),
        ]))]);

        self::assertSame($this->expected('b_one', $expected), $this->rulesOf($this->styles()->of($menu, null)));
    }

    public function testTheCornersOfABannerAreOnTheBannerItselfWhichIsWhatHasAPicture(): void
    {
        $banner = $this->written()->block('b_one', 'b_one', 'banner', 'Heading', [], design: $this->design(['r' => 16]));
        $menu = $this->menuOf([$this->entry('i_top', [], $this->written()->panel([
            $this->column('c_plain', [], [$banner]),
        ]))]);

        self::assertSame(
            $this->expected('b_one', ['>.mm__banner' => ['border-radius:16px']]),
            $this->rulesOf($this->styles()->of($menu, null))
        );
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, mixed>, array<string, mixed>, list<string>}>
     */
    public static function backgroundsBehindABlock(): array
    {
        return [
            'a block without a background on a dark column, which takes the column\'s' => [
                [],
                ['bg' => self::DARK],
                ['h' => ['fs' => 13]],
                [],
            ],
            'a block with a light background on a dark column' => [
                [],
                ['bg' => self::DARK],
                ['bg' => self::LIGHT],
                ['background-color:' . self::LIGHT, ...self::RETURNS_TO_THE_THEME],
            ],
            'a block with a light background in a dark panel, its column with none' => [
                ['panel' => ['bg' => self::DARK]],
                [],
                ['bg' => self::LIGHT],
                ['background-color:' . self::LIGHT, ...self::RETURNS_TO_THE_THEME],
            ],
            'a block with a dark background on a dark column' => [
                [],
                ['bg' => self::DARK],
                ['bg' => self::DARKER_ON_HOVER],
                ['background-color:' . self::DARKER_ON_HOVER],
            ],
        ];
    }

    /**
     * @param array<string, int|bool|string|array<string, int|bool|string>> $item
     * @param array<string, int|bool|string|array<string, int|bool|string>> $column
     * @param array<string, int|bool|string|array<string, int|bool|string>> $block
     * @param list<string> $declarations
     */
    #[DataProvider('backgroundsBehindABlock')]
    public function testABlocksBackgroundIsItsOwnElseItsColumnsElseItsPanels(
        array $item,
        array $column,
        array $block,
        array $declarations
    ): void {
        $menu = $this->menuOf([$this->entry('i_top', $item, $this->written()->panel([
            $this->column('c_one', $column, [$this->block('b_one', $block)]),
        ]))]);
        sort($declarations);

        self::assertSame(
            $declarations,
            $this->rulesOf($this->styles()->of($menu, null))[$this->selector('b_one', '')] ?? []
        );
    }

    public function testEveryPartWithADesignIsStyledOnceWhereverItStandsAndTheMenuCarriesItsAccent(): void
    {
        $written = $this->written();
        $group = ['bg' => self::DARK];
        $menu = $this->menuOf(
            [
                $this->entry('i_cats', $group, null, false, 'i_cats-1'),
                $this->entry('i_cats', $group, null, false, 'i_cats-2'),
                $this->entry('i_top', [], $written->dropdown([
                    $this->entry('i_drop', [], $written->dropdown([$this->entry('i_deep', ['fs' => 16])])),
                ])),
                $this->entry('i_tabs', [], $written->tabs([
                    $written->tab('t_one', 't_one', 'One', null, null, [$this->column('c_tab', ['gap' => 12], [])]),
                ])),
                $this->entry('i_plain', []),
            ],
            '#1f6f5c'
        );

        $css = $this->styles()->of($menu, null);

        self::assertSame(
            [
                'the menu' => ['--mm-hl-ink:#ffffff', '--mm-hl:#1f6f5c'],
                'parts styled' => [
                    $this->selector('c_tab', ''),
                    $this->selector('i_cats', self::TITLE),
                    $this->selector('i_deep', self::TITLE),
                ],
                'rules of the category group' => 1,
            ],
            [
                'the menu' => $this->rulesOf($css)[self::MENU] ?? [],
                'parts styled' => array_values(array_filter(
                    array_keys($this->rulesOf($css)),
                    static fn (string $selector): bool => str_contains($selector, 'data-mm-part')
                )),
                'rules of the category group' => substr_count($css, $this->selector('i_cats', self::TITLE) . '{'),
            ]
        );
    }

    public function testTextOnALightAccentIsTheThemesInk(): void
    {
        $rules = $this->rulesOf($this->styles()->of($this->menuOf([], '#e2b38a'), null));

        self::assertSame(
            ['--mm-hl-ink:' . self::INK, '--mm-hl:#e2b38a'],
            $rules[self::MENU] ?? []
        );
    }

    public function testTheColourOfEachSwatchOfAFilterIsStyledWithinItsBlockByTheKeyOfItsEntry(): void
    {
        $written = $this->written();
        $filter = $written->block('b_filter', 'b_filter', 'filter', '', [
            $written->entry('b_filter-o1', 'b_filter', 'Red', swatch: '#cc0000'),
            $written->entry('b_filter-o2', 'b_filter', 'Teal', swatch: '#0a8'),
            $written->entry('b_filter-o3', 'b_filter', 'Stripes', swatch: 'attribute/swatch/s.png'),
            $written->entry('b_filter-o4', 'b_filter', 'Odd', swatch: '#red;}x{'),
        ]);
        $menu = $this->menuOf([$this->entry('i_top', [], $written->panel([$this->column('c_plain', [], [$filter])]))]);

        self::assertSame(
            [
                $this->selector('b_filter', ' .mm__swatch[data-mm-swatch="b_filter-o1"]') => [
                    'background-color:#cc0000',
                ],
                $this->selector('b_filter', ' .mm__swatch[data-mm-swatch="b_filter-o2"]') => ['background-color:#0a8'],
            ],
            $this->rulesOf($this->styles()->of($menu, null))
        );
    }

    public function testAPartsDeclarationsOutrankTheMenusOwnRulesAndTheMenusDoNot(): void
    {
        $menu = $this->menuOf([$this->entry('i_sale', ['c' => '#ffe08a', 'fs' => 16])], '#1f6f5c');

        $css = $this->styles()->of($menu, null);

        self::assertSame(
            [
                self::MENU . '{--mm-hl:#1f6f5c;--mm-hl-ink:#ffffff}',
                $this->selector('i_sale', '') . '{--mm-item-ink:#ffe08a!important}',
                $this->selector('i_sale', self::TITLE) . '{color:#ffe08a!important;font-size:16px!important}',
            ],
            explode("\n", $css)
        );
    }

    public function testAPartIdentifierIsWrittenIntoItsSelectorAsAStringThatCannotEndTheStyle(): void
    {
        $menu = $this->menuOf([$this->entry('a"b</style>', ['fs' => 16])]);

        $css = $this->styles()->of($menu, null);

        self::assertSame(
            [
                'the end of a style element' => false,
                'the selector' => true,
            ],
            [
                'the end of a style element' => str_contains(strtolower($css), '</style'),
                'the selector' => str_contains(
                    $css,
                    '[data-mm-part="a\22 b\3c \2f style\3e "]>.mm__link{'
                ),
            ]
        );
    }

    public function testAMenuWithNothingOfItsOwnHasAnEmptyStylesheet(): void
    {
        $menu = $this->menuOf([$this->entry('i_top', [], $this->written()->panel([
            $this->column('c_plain', [], [$this->block('b_plain', [])]),
        ]))]);

        self::assertSame('', $this->styles()->of($menu, null));
    }

    private function styles(): MenuOwnStyles
    {
        $values = new DesignValues();
        $rules = new CssRules();
        $surfaces = new Surfaces(new Contrast());

        return new MenuOwnStyles(
            [
                'entry' => new EntryStyles($values, $rules, $surfaces),
                'column' => new ColumnStyles($values, $rules, $surfaces),
                'block' => new BlockStyles($values, $rules, $surfaces),
            ],
            $values,
            $rules,
            $surfaces
        );
    }

    private function written(): WrittenFactoryFake
    {
        return new WrittenFactoryFake();
    }

    /**
     * @param list<WrittenEntryInterface> $entries
     */
    private function menuOf(array $entries, string $accent = ''): WrittenMenuInterface
    {
        $written = $this->written();
        $design = (new MenuFactoryFake())
            ->design('center', false, [], 'hover', 'fade', 'drill', 'open', 'page', $accent);

        return $written->menu(
            $written->head(7, 1, self::CODE, 'r', 'b', 's', [], false, false, [], [], 'open', 'page', 'h'),
            'Main',
            $design,
            $entries
        );
    }

    /**
     * @param array<string, int|bool|string|array<string, int|bool|string>> $values
     */
    private function entry(
        string $partId,
        array $values,
        ?WrittenSubmenuInterface $submenu = null,
        bool $highlighted = false,
        string $key = ''
    ): WrittenEntryInterface {
        return $this->written()->entry(
            $key === '' ? $partId : $key,
            $partId,
            'Title',
            null,
            $submenu,
            highlighted: $highlighted,
            design: $this->design($values)
        );
    }

    /**
     * @param array<string, int|bool|string|array<string, int|bool|string>> $values
     * @param list<WrittenBlockInterface> $blocks
     */
    private function column(string $partId, array $values, array $blocks): WrittenColumnInterface
    {
        return $this->written()->column($partId, $partId, 12, [], [], $blocks, $this->design($values));
    }

    /**
     * @param array<string, int|bool|string|array<string, int|bool|string>> $values
     */
    private function block(string $partId, array $values): WrittenBlockInterface
    {
        $written = $this->written();
        $link = $written->entry($partId . '-l', 'l_' . $partId, 'A link', $written->link('/x'));

        return $written->block($partId, $partId, 'links', 'Heading', [$link], design: $this->design($values));
    }

    /**
     * @param array<string, int|bool|string|array<string, int|bool|string>> $values
     */
    private function design(array $values): ?WrittenDesignInterface
    {
        return $values === []
            ? null
            : $this->written()->design($values, '', null, WrittenDesignInterface::ICON_BEFORE);
    }

    /**
     * The selector of a part of the menu, with what follows it
     */
    private function selector(string $partId, string $then): string
    {
        $part = 'nav[data-mm="' . self::CODE . '"] [data-mm-part="' . $partId . '"]';

        return match ($then) {
            self::HOVER => $part . '>.mm__link:hover,' . $part . '>.mm__link:focus-visible',
            self::LINKS_HOVER => $part . self::LINKS . ':hover,' . $part . self::LINKS . ':focus-visible',
            default => $part . $then,
        };
    }

    /**
     * The rules expected of one part, by their selectors
     *
     * @param array<string, list<string>> $expected What follows the part's selector → its declarations
     * @return array<string, list<string>>
     */
    private function expected(string $partId, array $expected): array
    {
        $rules = [];
        foreach ($expected as $then => $declarations) {
            sort($declarations);
            $rules[$this->selector($partId, (string)$then)] = $declarations;
        }
        ksort($rules);

        return $rules;
    }

    /**
     * The rules of a stylesheet, by their selectors, each with its declarations sorted and their importance left out
     *
     * @return array<string, list<string>>
     */
    private function rulesOf(string $css): array
    {
        preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $found, PREG_SET_ORDER);
        $rules = [];
        foreach ($found as [, $selector, $body]) {
            $declarations = array_map(
                static fn (string $declaration): string => str_replace('!important', '', trim($declaration)),
                array_values(array_filter(explode(';', $body), static fn (string $part): bool => trim($part) !== ''))
            );
            sort($declarations);
            $rules[trim($selector)] = $declarations;
        }
        ksort($rules);

        return $rules;
    }
}
