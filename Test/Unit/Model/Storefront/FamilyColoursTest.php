<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Storefront;

use Hryvinskyi\MegaMenuFrontend\Model\Storefront\FamilyColours;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The colours a theme family draws an undesigned menu with are its ink, its bar, its panel, its soft text and its
 * accent, each six hex digits after a #; a family configured without one of them, or with something that is not such
 * a colour, cannot be made, because the editor would draw its sample with a colour the storefront does not have
 */
class FamilyColoursTest extends TestCase
{
    private const COLOURS = [
        'ink' => '#333333',
        'bar' => '#FFFFFF',
        'panel' => '#ffffff',
        'soft' => '#6d6d6d',
        'accent' => '#C4281C',
    ];

    public function testTheFiveColoursAreReadInTheirOrderWrittenInSmallLetters(): void
    {
        self::assertSame(
            ['ink' => '#333333', 'bar' => '#ffffff', 'panel' => '#ffffff', 'soft' => '#6d6d6d', 'accent' => '#c4281c'],
            (new FamilyColours())->read('hyva', array_reverse(self::COLOURS))
        );
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function wrongColours(): array
    {
        $withoutAccent = self::COLOURS;
        unset($withoutAccent['accent']);

        return [
            'a colour left out' => [$withoutAccent],
            'three hex digits' => [['soft' => '#666'] + self::COLOURS],
            'a colour by name' => [['ink' => 'black'] + self::COLOURS],
            'a colour that is no text' => [['bar' => 255] + self::COLOURS],
        ];
    }

    /**
     * @param array<string, mixed> $colours
     */
    #[DataProvider('wrongColours')]
    public function testAFamilyWithoutOneOfItsColoursOrWithOneThatIsNoColourIsRefused(array $colours): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"hyva"');

        (new FamilyColours())->read('hyva', $colours);
    }
}
