<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Storefront;

use Hryvinskyi\MegaMenuFrontend\Model\Storefront\BarType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A bar type is read from the container, which hands numbers over as text, and holds only measures a bar can be
 * drawn with: no width below nothing, no size of nothing, a weight a font has, a font family to draw in
 */
class BarTypeTest extends TestCase
{
    /**
     * The measures of a bar type as the container hands them over
     */
    private const MEASURES = [
        'weight' => '600',
        'size' => '14',
        'capsSize' => '12.5',
        'letterSpacing' => '0',
        'capsLetterSpacing' => '0.09',
        'gap' => '28',
        'toggleWidth' => '24',
        'openMarkGap' => '6',
        'outsideMarkGap' => '4',
        'badgeBase' => '18',
        'badgeSize' => '10',
        'badgeWeight' => '600',
        'badgeLetterSpacing' => '0.06',
        'maxWidth' => '1280',
        'sideRoom' => '40',
    ];

    public function testNumbersTheContainerHandsOverAsTextAreReadAsNumbers(): void
    {
        $type = $this->barType([]);

        self::assertSame([12.5, 600, 28.0], [$type->getCapsSize(), $type->getWeight(), $type->getGap()]);
    }

    public function testAWidthOfNothingAndATighterLetterSpacingAreTaken(): void
    {
        $type = $this->barType(['outsideMarkGap' => '0', 'letterSpacing' => '-0.02']);

        self::assertSame([0.0, -0.02], [$type->getOutsideMarkGap(), $type->getLetterSpacing()]);
    }

    /**
     * @param array<string, string|null> $changes
     */
    #[DataProvider('measuresNoBarIsDrawnWith')]
    public function testAMeasureNoBarCanBeDrawnWithIsRefused(array $changes): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->barType($changes);
    }

    /**
     * Each row is a class of value its check refuses, at the edge where it starts
     *
     * @return array<string, array{array<string, string|null>}>
     */
    public static function measuresNoBarIsDrawnWith(): array
    {
        return [
            'a width below nothing' => [['gap' => '-0.5']],
            'a width that is not a number' => [['sideRoom' => 'wide']],
            'a size of nothing' => [['capsSize' => '0']],
            'a weight below the lightest a font has' => [['weight' => '0']],
            'a weight above the heaviest a font has' => [['badgeWeight' => '1001']],
            'a weight between two whole ones' => [['weight' => '600.5']],
            'a letter-spacing that is not a number' => [['capsLetterSpacing' => 'wide']],
            'a measure that is missing' => [['outsideMarkGap' => null]],
        ];
    }

    public function testABarTypeWithNoFontFamilyIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new BarType(' ', '', "\u{25BE}", "\u{2197}", self::MEASURES);
    }

    /**
     * A bar type of the measures above with some changed; a change to null takes the measure out
     *
     * @param array<string, string|null> $changes
     * @return BarType
     */
    private function barType(array $changes): BarType
    {
        return new BarType(
            "'Open Sans', 'Helvetica Neue', Helvetica, Arial, sans-serif",
            'fonts/opensans/semibold/opensans-600.woff2',
            "\u{25BE}",
            "\u{2197}",
            array_filter(array_merge(self::MEASURES, $changes), static fn (?string $value): bool => $value !== null)
        );
    }
}
