<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Check;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\CheckFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Check\PanelLinks;
use Hryvinskyi\MegaMenuFrontend\Model\Check\PanelWeight;
use Hryvinskyi\MegaMenuFrontend\Model\Check\PictureBytesInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Check\PictureWeight;
use Hryvinskyi\MegaMenuFrontend\Model\Check\PrintedPicturesInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The heaviest panel is the one whose pictures cost a visitor the most at once: the pictures of one tab when they are
 * asked for as a tab opens, else those of the whole panel, each file once; above 250 KB it is a warning
 *
 * @phpstan-import-type PanelPicturesShape from PrintedPicturesInterface
 * @phpstan-import-type PictureShape from PrintedPicturesInterface
 */
class PictureWeightTest extends TestCase
{
    private const STORE_VIEW = 1;
    private const OTHER_STORE_VIEW = 2;

    /**
     * What the pictures of these tests weigh, by address
     */
    private const FILES = [
        'small.jpg' => 30_000,
        'big.jpg' => 200_000,
        'rest-of-250.jpg' => 56_000,
        'rest-and-a-byte.jpg' => 56_001,
        'big@2x.jpg' => 300_000,
    ];

    /**
     * @return array<string, array{string, string, int}> The second picture of the heavier panel, and what is found
     */
    public static function limits(): array
    {
        return [
            'exactly 250 KB' => ['rest-of-250.jpg', 'ok', 250],
            'one byte more' => ['rest-and-a-byte.jpg', 'warn', 251],
        ];
    }

    /**
     * @param string $second
     * @param string $tone
     * @param int $kb
     */
    #[DataProvider('limits')]
    public function testTheHeaviestPanelWarnsAbove250KilobytesAndCountsAFileShownTwiceOnce(
        string $second,
        string $tone,
        int $kb
    ): void {
        self::assertSame(
            [['picture_weight', $tone, 'heavy', null, $this->facts($kb, 2, 'panel')]],
            $this->found([
                $this->panel('light', [$this->picture('small.jpg')]),
                $this->panel('heavy', [
                    $this->picture('big.jpg'),
                    $this->picture($second),
                    $this->picture('big.jpg'),
                ]),
            ])
        );
    }

    public function testAPanelOfTabsIsHeldToTheLimitByItsHeaviestTab(): void
    {
        $tabs = [
            [$this->picture('small.jpg')],
            [$this->picture('big.jpg'), $this->picture('small.jpg')],
            [$this->picture('big.jpg')],
        ];

        self::assertSame(
            [['picture_weight', 'ok', 'shoes', null, $this->facts(225, 2, 'tab')]],
            $this->found([$this->panel('shoes', [], $tabs)])
        );
    }

    public function testPicturesLoadedWithThePageAreWeighedForAllTabsTogether(): void
    {
        $tabs = [[$this->picture('big.jpg')], [$this->picture('rest-and-a-byte.jpg')], [$this->picture('big.jpg')]];

        self::assertSame(
            [['picture_weight', 'warn', 'shoes', null, $this->facts(251, 2, 'page')]],
            $this->found([$this->panel('shoes', [], $tabs, false)])
        );
    }

    public function testAPictureOfferedInTwoSizesWeighsWhatAVisitorOfADenseScreenLoads(): void
    {
        self::assertSame(
            [['picture_weight', 'warn', 'heavy', null, $this->facts(293, 1, 'panel')]],
            $this->found([$this->panel('heavy', [$this->picture('big.jpg', 'big@2x.jpg')])])
        );
    }

    public function testThePanelIsReportedAsTheStoreViewWhereItIsHeaviestShowsIt(): void
    {
        $written = new WrittenFactoryFake();
        $linked = $written->dropdown([$written->entry('one', 'one', 'One', $written->link('/one'))]);

        self::assertSame(
            [['picture_weight', 'ok', 'offers', null, $this->facts(196, 1, 'panel', 1)]],
            $this->found(
                [$this->panel('offers', [$this->picture('small.jpg')])],
                [$this->panel('offers', [$this->picture('big.jpg')], [], true, $linked)]
            )
        );
    }

    public function testAMenuWhosePanelsShowNoPictureSaysOk(): void
    {
        self::assertSame(
            [['picture_weight', 'ok', null, null, ['kb' => 0, 'pictures' => 0]]],
            $this->found([$this->panel('plain', [], [[], []])])
        );
    }

    public function testOnlyDestinationsInsideTheReportedPanelCountAcrossAllTabs(): void
    {
        $written = new WrittenFactoryFake();
        $link = $written->link('/sale');
        $entries = [
            $written->entry('one', 'group', 'Sale', $link),
            $written->entry('label', 'group', 'Heading'),
            $written->entry('blank', 'group', 'Unavailable', $written->link(' ')),
        ];
        $all = $written->entry('all', 'group', 'All sale', $link);
        $group = $written->block('group', 'group', 'cats', entries: $entries, all: $all);
        $banner = $written->block('banner', 'banner', 'banner', link: $link, values: ['cta' => 'Shop']);
        $tabs = $written->tabs([
            $written->tab('women', 'heavy', 'Women', $link, null, [
                $written->column('first', 'left', 12, [], [], [$group]),
            ]),
            $written->tab('men', 'heavy', 'Men', null, null, [
                $written->column('second', 'left', 12, [], [], [$banner]),
            ]),
        ]);

        self::assertSame(4, $this->linksOf($tabs));
    }

    public function testADropdownIncludesTheDestinationsBelowItsLabels(): void
    {
        $written = new WrittenFactoryFake();
        $nested = $written->dropdown([$written->entry('shoe', 'shoe', 'Shoes', $written->link('/shoes'))]);

        self::assertSame(2, $this->linksOf($written->dropdown([
            $written->entry('sale', 'sale', 'Sale', $written->link('/sale')),
            $written->entry('more', 'more', 'More', null, $nested),
        ])));
    }

    /**
     * The number of links the finding gives for a panel of one picture
     *
     * @param WrittenSubmenuInterface $submenu
     * @return string|int|bool|null
     */
    private function linksOf(WrittenSubmenuInterface $submenu): string|int|bool|null
    {
        $light = $this->panel('light', [$this->picture('small.jpg')]);
        $found = $this->found([$light, $this->panel('heavy', [$this->picture('big.jpg')], [], true, $submenu)]);

        return $found[0][4]['links'] ?? null;
    }

    /**
     * The facts of a panel
     *
     * @param int $kb
     * @param int $pictures
     * @param string $per
     * @param int $links
     * @return array<string, string|int>
     */
    private function facts(int $kb, int $pictures, string $per, int $links = 0): array
    {
        return ['kb' => $kb, 'pictures' => $pictures, 'per' => $per, 'links' => $links];
    }

    /**
     * What the check finds in a menu, written for a store view for each list of panels
     *
     * @param list<PanelPicturesShape> ...$storeViews
     * @return list<array{string, string, string|null, int|null, array<string, string|int|bool|null>}>
     */
    private function found(array ...$storeViews): array
    {
        $printed = $this->createStub(PrintedPicturesInterface::class);
        $printed->method('of')->willReturnCallback(
            static fn (WrittenMenuInterface $menu): array => $storeViews[$menu->getHead()->getStoreId() - 1] ?? []
        );
        $bytes = $this->createStub(PictureBytesInterface::class);
        $bytes->method('of')->willReturnCallback(static fn (string $url): int => self::FILES[$url] ?? 0);
        $check = new PictureWeight(new CheckFixture(), $printed, new PanelWeight($bytes), new PanelLinks());
        $menus = [$this->menu(self::STORE_VIEW), $this->menu(self::OTHER_STORE_VIEW)];

        return CheckFixture::rows($check->findingsIn(array_slice($menus, 0, count($storeViews))));
    }

    private function menu(int $storeId): WrittenMenuInterface
    {
        return $this->createConfiguredStub(WrittenMenuInterface::class, [
            'getHead' => $this->createConfiguredStub(WrittenHeadInterface::class, ['getStoreId' => $storeId]),
        ]);
    }

    /**
     * The pictures a panel prints
     *
     * @param string $partId
     * @param list<PictureShape> $pictures Those shown whichever tab is open
     * @param list<list<PictureShape>> $tabs
     * @param bool $waits Whether they are asked for once their panel opens
     * @param WrittenSubmenuInterface|null $submenu Null for a panel that holds no link
     * @return PanelPicturesShape
     */
    private function panel(
        string $partId,
        array $pictures,
        array $tabs = [],
        bool $waits = true,
        ?WrittenSubmenuInterface $submenu = null
    ): array {
        return [
            'partId' => $partId,
            'submenu' => $submenu ?? (new WrittenFactoryFake())->dropdown([]),
            'waits' => $waits,
            'shared' => $pictures,
            'tabs' => $tabs,
        ];
    }

    /**
     * The attributes of a printed picture
     *
     * @param string $url
     * @param string $twice The file of twice the size; '' for none
     * @return PictureShape
     */
    private function picture(string $url, string $twice = ''): array
    {
        return ['src' => $url]
            + ($twice === '' ? [] : ['srcset' => $twice . ' 2x'])
            + ['width' => '4', 'height' => '5'];
    }
}
