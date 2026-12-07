<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\BarWidth;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The breakpoint from which the menu is a bar, by its name and its width in pixels: the menu's own breakpoint for
 * the breakpoint set of the store view's theme family, else the family's; none without a family
 */
class BarWidthTest extends TestCase
{
    private const BREAKPOINTS = ['narrow' => 0, 'wide' => 900, 'wider' => 1200];

    /**
     * @return array<string, array{array<string, string>, bool, string, string|null, int|null}>
     */
    public static function menus(): array
    {
        return [
            "the menu's own breakpoint of the family's set" => [['family' => 'wider'], true, 'wide', 'wider', 1200],
            'a menu that names none takes the family\'s' => [[], true, 'wide', 'wide', 900],
            'a breakpoint named only for another set is not used' => [['other' => 'wider'], true, 'wide', 'wide', 900],
            'a breakpoint the family does not have is not used' => [['family' => 'gone'], true, 'wide', 'wide', 900],
            'a family whose own breakpoint it does not have names none' => [[], true, 'gone', null, null],
            'no family names none' => [['family' => 'wider'], false, 'wide', null, null],
        ];
    }

    /**
     * @param array<string, string> $menuBarFrom Breakpoint set → the menu's own breakpoint
     */
    #[DataProvider('menus')]
    public function testTheBarStartsAtTheMenusOwnBreakpointElseAtTheFamilys(
        array $menuBarFrom,
        bool $withFamily,
        string $familyBarFrom,
        ?string $name,
        ?int $width
    ): void {
        $design = $this->createStub(MenuDesignInterface::class);
        $design->method('getBarFrom')->willReturnCallback(
            static fn (string $set): string => $menuBarFrom[$set] ?? ''
        );
        $family = $this->createConfiguredStub(ThemeFamilyInterface::class, [
            'getCode' => 'family',
            'getBreakpoints' => self::BREAKPOINTS,
            'getBarFrom' => $familyBarFrom,
        ]);

        $barWidth = new BarWidth();
        $shown = $withFamily ? $family : null;

        self::assertSame(
            ['name' => $name, 'width' => $width],
            ['name' => $barWidth->nameOf($design, $shown), 'width' => $barWidth->of($design, $shown)]
        );
    }
}
