<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\ViewModel;

use Hryvinskyi\MegaMenuFrontend\Api\BottomBarLinkInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\BottomBarLinks;
use Hryvinskyi\MegaMenuFrontend\Model\Render\ElementIds;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PartIconDrawings;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PrintedMenu;
use Hryvinskyi\MegaMenuFrontend\ViewModel\MenuBottomBar;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The chosen link of the bottom bar shows its icon filled; a link another module adds may name an icon that has no
 * filled drawing, and keeps its outline then rather than losing its icon
 */
class MenuBottomBarTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function icons(): array
    {
        return [
            'drawn both ways' => ['home', 'filled home'],
            'drawn in outline only' => ['wishlist', 'outlined wishlist'],
        ];
    }

    #[DataProvider('icons')]
    public function testTheChosenLinkShowsItsIconFilledWhenThereIsSuchADrawing(string $icon, string $expected): void
    {
        $bar = new MenuBottomBar(
            new BottomBarLinks(),
            $this->drawings(['home' => 'outlined home', 'wishlist' => 'outlined wishlist']),
            $this->drawings(['home' => 'filled home']),
            new ElementIds(),
            $this->createStub(PrintedMenu::class)
        );

        self::assertSame(
            $expected,
            $bar->getChosenDrawing($this->createConfiguredStub(BottomBarLinkInterface::class, ['getIcon' => $icon]))
        );
    }

    /**
     * @param array<string, string> $drawn Icon → its drawing
     */
    private function drawings(array $drawn): PartIconDrawings
    {
        $drawings = $this->createStub(PartIconDrawings::class);
        $drawings->method('of')->willReturnCallback(static fn (string $icon): string => $drawn[$icon] ?? '');

        return $drawings;
    }
}
