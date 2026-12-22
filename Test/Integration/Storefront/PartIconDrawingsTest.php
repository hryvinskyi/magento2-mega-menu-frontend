<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\Icons\Api\SvgIconRendererInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\PartIconsInterface;
use Hryvinskyi\MegaMenuFrontend\Api\BottomBarLinkInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\BottomBarLinks;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PartIconDrawings;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\TestFramework\Fixture\AppArea;
use PHPUnit\Framework\TestCase;

/**
 * Every icon an editor can give a part is drawn on the storefront from the shared icon sets, as a drawing a screen
 * reader skips; a stored name the icon set renamed still draws its glyph, and all of them may be drawn from another set
 */
#[AppArea('frontend')]
class PartIconDrawingsTest extends TestCase
{
    public function testEveryIconOfTheEditorsVocabularyHasADrawingAScreenReaderSkips(): void
    {
        $drawings = Menus::get(PartIconDrawings::class);
        $names = Menus::get(PartIconsInterface::class)->names();
        $undrawn = [];
        foreach ($names as $name) {
            $drawing = $drawings->of($name);
            if (!str_starts_with($drawing, '<svg')
                || !str_contains($drawing, 'aria-hidden="true"')
                || !str_contains($drawing, 'focusable="false"')
            ) {
                $undrawn[] = $name;
            }
        }

        self::assertSame(
            ['icons named' => true, 'without such a drawing' => []],
            ['icons named' => $names !== [], 'without such a drawing' => $undrawn]
        );
    }

    public function testAMenuDrawnWithTheLineIconsHasEveryIconItPrintsOnceTheSetsOwnNamesAreGiven(): void
    {
        $drawings = Menus::create(PartIconDrawings::class, [
            'set' => 'lucide',
            'glyphs' => ['lucide' => ['bolt' => 'zap', 'person' => 'user', 'language' => 'globe']],
        ]);
        $names = [
            ...Menus::get(PartIconsInterface::class)->names(),
            ...array_map(
                static fn (BottomBarLinkInterface $link): string => $link->getIcon(),
                Menus::get(BottomBarLinks::class)->all()
            ),
            'language',
            'add',
        ];

        self::assertSame(
            [
                'drawn as nothing' => [],
                'bolt' => Menus::get(SvgIconRendererInterface::class)->render('lucide', 'zap', 'mm__icon'),
            ],
            [
                'drawn as nothing' => array_values(array_filter(
                    $names,
                    static fn (string $name): bool => $drawings->of($name) === ''
                )),
                'bolt' => $drawings->of('bolt'),
            ]
        );
    }

    public function testARenamedIconIsTheSharedSetsGlyphUnderItsCurrentName(): void
    {
        self::assertSame(
            Menus::get(SvgIconRendererInterface::class)->render('material-symbols-outlined', 'sell', 'mm__icon'),
            Menus::get(PartIconDrawings::class)->of('local_offer')
        );
    }
}
