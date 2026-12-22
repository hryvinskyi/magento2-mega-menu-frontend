<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\TabAllLink;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A tab's own page can always be reached from the tab's panel, since a click on the tab only shows the panel: the
 * panel ends with a link to it, unless one of its blocks already prints that link on every screen
 */
class TabAllLinkTest extends TestCase
{
    private const DRESSES = 'https://shop.test/dresses.html';
    private const SKIRTS = 'https://shop.test/skirts.html';
    private const HIDDEN = ['luma' => ['m']];

    /**
     * @return array<string, array{string|null, list<WrittenColumnInterface>, bool}>
     */
    public static function tabs(): array
    {
        return [
            'no block leads to the page' => [self::DRESSES, [self::column(null)], true],
            'a block leads to another page' => [self::DRESSES, [self::column(self::SKIRTS)], true],
            'a block of a later column leads to it' => [
                self::DRESSES,
                [self::column(null), self::column(self::DRESSES)],
                false,
            ],
            'a block that does is not shown on a screen' => [
                self::DRESSES,
                [self::column(self::DRESSES, blockHidden: self::HIDDEN)],
                true,
            ],
            'the column of a block that does is not shown on a screen' => [
                self::DRESSES,
                [self::column(self::DRESSES, columnHidden: self::HIDDEN)],
                true,
            ],
            'the tab has no page' => [null, [self::column(null)], false],
        ];
    }

    /**
     * @param list<WrittenColumnInterface> $columns
     */
    #[DataProvider('tabs')]
    public function testThePanelEndsWithALinkToTheTabsPageUnlessABlockPrintsIt(
        ?string $page,
        array $columns,
        bool $expected
    ): void {
        $written = new WrittenFactoryFake();
        $link = $page === null ? null : $written->link($page, false, 'c20');

        self::assertSame($expected, (new TabAllLink())->isNeeded($written->tab('t', 't', 'Dresses', $link, 3, $columns)));
    }

    /**
     * A column of one block, whose "All" link leads to an address, or which has none
     *
     * @param array<string, list<string>> $blockHidden
     * @param array<string, list<string>> $columnHidden
     */
    private static function column(
        ?string $all,
        array $blockHidden = [],
        array $columnHidden = []
    ): WrittenColumnInterface {
        $written = new WrittenFactoryFake();
        $entry = $all === null ? null : $written->entry('b:1', 'b', 'Page', $written->link($all, false, 'c1'));

        return $written->column('c', 'c', 12, [], $columnHidden, [
            $written->block('b', 'b', 'cats', all: $entry, hidden: $blockHidden),
        ]);
    }
}
