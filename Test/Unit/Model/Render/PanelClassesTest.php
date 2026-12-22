<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PanelClasses;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The classes of a panel's columns and blocks on the twelve-column grid: the width where no breakpoint gives
 * another, the widths and the screens it is not shown on of the store view's breakpoint set alone, named with that
 * set's breakpoint names
 */
class PanelClassesTest extends TestCase
{
    private const WIDTHS = ['family' => ['l' => 4, 'xl' => 6], 'other' => ['l' => 2]];
    private const HIDDEN = ['family' => ['phone', 'xl'], 'other' => ['m']];

    /**
     * @return array<string, array{array<string, array<string, int>>, array<string, list<string>>, string|null, string}>
     */
    public static function columns(): array
    {
        return [
            "the widths and screens of the store view's breakpoint set" => [
                self::WIDTHS,
                self::HIDDEN,
                'family',
                'mm__col mm-w-3 mm-w-l-4 mm-w-xl-6 mm-hide-phone mm-hide-xl',
            ],
            'widths and screens stored only for another breakpoint set' => [
                ['other' => ['l' => 2]],
                ['other' => ['m']],
                'family',
                'mm__col mm-w-3',
            ],
            'a store view without a theme family has the base width only' => [
                self::WIDTHS,
                self::HIDDEN,
                null,
                'mm__col mm-w-3',
            ],
        ];
    }

    /**
     * @param array<string, array<string, int>> $widths
     * @param array<string, list<string>> $hidden
     */
    #[DataProvider('columns')]
    public function testAColumnCarriesItsWidthsAndTheScreensItIsNotShownOnOfTheStoreViewsBreakpointSet(
        array $widths,
        array $hidden,
        ?string $breakpointSet,
        string $classes
    ): void {
        $column = $this->createConfiguredStub(WrittenColumnInterface::class, [
            'getWidth' => 3,
            'getWidths' => $widths,
            'getHidden' => $hidden,
        ]);

        self::assertSame($classes, (new PanelClasses())->ofColumn($column, $breakpointSet));
    }

    /**
     * @return array<string, array{string|null, string}>
     */
    public static function blocks(): array
    {
        return [
            "the screens of the store view's breakpoint set" => [
                'family',
                'mm__block mm__block--banner mm-hide-phone mm-hide-xl',
            ],
            'a store view without a theme family' => [null, 'mm__block mm__block--banner'],
        ];
    }

    #[DataProvider('blocks')]
    public function testABlockCarriesItsKindAndTheScreensItIsNotShownOnOfTheStoreViewsBreakpointSet(
        ?string $breakpointSet,
        string $classes
    ): void {
        $block = $this->createConfiguredStub(WrittenBlockInterface::class, [
            'getKind' => 'banner',
            'getHidden' => self::HIDDEN,
        ]);

        self::assertSame($classes, (new PanelClasses())->ofBlock($block, $breakpointSet));
    }
}
