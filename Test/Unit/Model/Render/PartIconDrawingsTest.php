<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PartIconDrawings;
use PHPUnit\Framework\TestCase;

/**
 * The drawings of the icons the menu prints: an icon is its name's glyph in the menu's icon set, or the glyph that set
 * is told to draw it as, classed as a menu icon and drawn once; an icon the set lacks, and any icon when the set cannot
 * be drawn from, is drawn as nothing rather than failing the page, and said once
 */
class PartIconDrawingsTest extends TestCase
{
    public function testAnIconIsItsGlyphInTheMenusSetClassedAsAMenuIconAndDrawnOnce(): void
    {
        $icons = new RecordingIconRenderer(['strokes' => ['home']]);
        $drawings = new PartIconDrawings($icons, new LoggerFake(), 'strokes');

        self::assertSame(
            ['<svg class="mm__icon">home</svg>', '<svg class="mm__icon">home</svg>', ['strokes/home/mm__icon/']],
            [$drawings->of('home'), $drawings->of('home'), $icons->asked]
        );
    }

    public function testAnIconOfAnotherSetIsDrawnFromThatSetApartFromTheMenusOwnOfTheSameName(): void
    {
        $icons = new RecordingIconRenderer(['strokes' => ['home'], 'shapes' => ['home']]);
        $drawings = new PartIconDrawings($icons, new LoggerFake(), 'strokes');
        $drawings->of('home');
        $drawings->of('home', 'shapes');
        $drawings->of('home', 'shapes');

        self::assertSame(['strokes/home/mm__icon/', 'shapes/home/mm__icon/'], $icons->asked);
    }

    public function testAnIconNamedWithoutASetIsTheGlyphTheMenusSetIsToldToDrawItAsAndOneNamedWithThatSetIsNot(): void
    {
        $icons = new RecordingIconRenderer(['strokes' => ['bolt', 'zap']]);
        $drawings = new PartIconDrawings($icons, new LoggerFake(), 'strokes', ['strokes' => ['bolt' => 'zap']]);
        $drawings->of('bolt');
        $drawings->of('bolt', 'strokes');

        self::assertSame(['strokes/zap/mm__icon/', 'strokes/bolt/mm__icon/'], $icons->asked);
    }

    public function testTheNamesOfOneSetSayNothingOfDrawingsMadeFromAnother(): void
    {
        $icons = new RecordingIconRenderer(['shapes' => ['bolt']]);
        $drawings = new PartIconDrawings($icons, new LoggerFake(), 'shapes', ['strokes' => ['bolt' => 'zap']]);
        $drawings->of('bolt');

        self::assertSame(['shapes/bolt/mm__icon/'], $icons->asked);
    }

    public function testAnIconTheSetLacksIsDrawnAsNothingAndSaidOnce(): void
    {
        $log = new LoggerFake();
        $drawings = new PartIconDrawings(new RecordingIconRenderer(['strokes' => ['home']]), $log, 'strokes');

        self::assertSame(
            ['drawn' => ['', ''], 'icons named in the log' => ['unmapped']],
            [
                'drawn' => [$drawings->of('unmapped'), $drawings->of('unmapped')],
                'icons named in the log' => array_map(
                    static fn (array $entry): mixed => $entry['context']['icon'] ?? null,
                    $log->entries
                ),
            ]
        );
    }

    public function testEveryIconIsDrawnAsNothingWhenTheSetIsNotPooledOrCannotBeRead(): void
    {
        $log = new LoggerFake();
        $unpooled = new PartIconDrawings(new RecordingIconRenderer([]), $log, 'strokes');
        $unreadable = new PartIconDrawings(new RecordingIconRenderer(['strokes' => false]), $log, 'strokes');

        self::assertSame(
            ['drawn' => ['', ''], 'icons named in the log' => ['home', 'star']],
            [
                'drawn' => [$unpooled->of('home'), $unreadable->of('star')],
                'icons named in the log' => array_map(
                    static fn (array $entry): mixed => $entry['context']['icon'] ?? null,
                    $log->entries
                ),
            ]
        );
    }
}
