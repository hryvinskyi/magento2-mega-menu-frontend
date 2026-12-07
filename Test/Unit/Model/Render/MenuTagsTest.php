<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuTags;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The cache tags a printed menu carries: the bar's and the store view's header tag always, and the submenus' tag
 * with the tags of the menu's blocks only when the submenus are printed with it
 */
class MenuTagsTest extends TestCase
{
    /**
     * @return array<string, array{bool, list<string>}>
     */
    public static function printings(): array
    {
        return [
            'submenus printed with the bar' => [true, ['bar 7', 'header 3', 'submenus 7', 'cat_p']],
            'the bar alone' => [false, ['bar 7', 'header 3']],
        ];
    }

    /**
     * @param list<string> $tags
     */
    #[DataProvider('printings')]
    public function testAPrintedMenuCarriesTheTagsOfWhatItPrints(bool $submenusWithPage, array $tags): void
    {
        $names = $this->createStub(MenuCacheTagsInterface::class);
        $names->method('ofMenu')->willReturnCallback(static fn (int $id): string => 'bar ' . $id);
        $names->method('ofSubmenus')->willReturnCallback(static fn (int $id): string => 'submenus ' . $id);
        $names->method('ofHeader')->willReturnCallback(static fn (int $id): string => 'header ' . $id);
        $head = $this->createConfiguredStub(WrittenHeadInterface::class, [
            'getMenuId' => 7,
            'getStoreId' => 3,
            'getCacheTags' => ['cat_p'],
        ]);

        self::assertSame($tags, (new MenuTags($names))->of($head, $submenusWithPage));
    }
}
