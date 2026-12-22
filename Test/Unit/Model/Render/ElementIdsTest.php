<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuFrontend\Model\Render\ElementIds;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The ids of a printed menu's elements: built from the menu's identifier and the entry's key, and, for a print
 * placed by hand, from the block's name, so the header's print and a second print of the same menu on one page
 * never share an id
 */
class ElementIdsTest extends TestCase
{
    /**
     * @return array<string, array{string, string, string}>
     */
    public static function prints(): array
    {
        return [
            "the header's print, whatever its block is called" => ['', 'page.header.menu', ''],
            'a print placed by hand takes its block name, made fit for an id' => [
                'main-menu',
                'footer.Links 2',
                '--footer-Links-2',
            ],
            'a print placed by hand by a block without a name' => ['main-menu', '', ''],
        ];
    }

    #[DataProvider('prints')]
    public function testOnlyAPrintPlacedByHandHasASuffixAndItComesFromItsBlocksName(
        string $menuCode,
        string $blockName,
        string $suffix
    ): void {
        self::assertSame($suffix, (new ElementIds())->suffix($menuCode, $blockName));
    }

    public function testTheBarAPanelAndTheBottomBarAreNamedByTheMenusIdentifierTheEntrysKeyAndThePrintsSuffix(): void
    {
        $ids = new ElementIds();

        self::assertSame(
            [
                'mm-main-menu-bar',
                'mm-main-menu-p-i_bags',
                'mm-main-menu--footer-bar',
                'mm-main-menu--footer-p-i_bags',
                'mm-main-menu-bottom',
                'mm-main-menu--footer-bottom',
            ],
            [
                $ids->bar('main-menu', ''),
                $ids->panel('main-menu', '', 'i_bags'),
                $ids->bar('main-menu', '--footer'),
                $ids->panel('main-menu', '--footer', 'i_bags'),
                $ids->bottomBar('main-menu', ''),
                $ids->bottomBar('main-menu', '--footer'),
            ]
        );
    }

    public function testATabItsPanelAndABlockAreNamedByTheMenusIdentifierThePartsKeyAndThePrintsSuffix(): void
    {
        $ids = new ElementIds();

        self::assertSame(
            [
                'mm-main-menu-t-i_women@4',
                'mm-main-menu-tp-i_women@4',
                'mm-main-menu-b-b_new@4',
                'mm-main-menu--footer-t-i_women@4',
                'mm-main-menu--footer-tp-i_women@4',
                'mm-main-menu--footer-b-b_new@4',
            ],
            [
                $ids->tab('main-menu', '', 'i_women@4'),
                $ids->tabPanel('main-menu', '', 'i_women@4'),
                $ids->block('main-menu', '', 'b_new@4'),
                $ids->tab('main-menu', '--footer', 'i_women@4'),
                $ids->tabPanel('main-menu', '--footer', 'i_women@4'),
                $ids->block('main-menu', '--footer', 'b_new@4'),
            ]
        );
    }
}
