<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\EntryClasses;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The classes an entry of the menu carries: its highlight, and the screens it is not shown on, taken only from the
 * breakpoint set of the store view's theme family
 */
class EntryClassesTest extends TestCase
{
    /**
     * @return array<string, array{bool, array<string, list<string>>, string|null, string}>
     */
    public static function entries(): array
    {
        return [
            'a plain entry' => [false, [], 'family', 'mm__item'],
            'a highlighted entry' => [true, [], 'family', 'mm__item mm__item--hl'],
            "the screens of the family's breakpoint set" => [
                false,
                ['family' => ['narrow', 'wide'], 'other' => ['huge']],
                'family',
                'mm__item mm-hide-narrow mm-hide-wide',
            ],
            'screens stored only for another breakpoint set' => [false, ['other' => ['narrow']], 'family', 'mm__item'],
            'screens stored while the store view has no theme family' => [
                false,
                ['family' => ['narrow']],
                null,
                'mm__item',
            ],
        ];
    }

    /**
     * @param array<string, list<string>> $hidden
     */
    #[DataProvider('entries')]
    public function testAnEntryCarriesItsHighlightAndTheScreensOfTheStoreViewsFamilyItIsNotShownOn(
        bool $highlighted,
        array $hidden,
        ?string $breakpointSet,
        string $classes
    ): void {
        $entry = $this->createConfiguredStub(WrittenEntryInterface::class, [
            'isHighlighted' => $highlighted,
            'getHidden' => $hidden,
        ]);

        self::assertSame($classes, (new EntryClasses())->ofItem($entry, $breakpointSet));
    }
}
