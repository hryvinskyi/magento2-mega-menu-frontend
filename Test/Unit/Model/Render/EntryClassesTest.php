<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\EntryClasses;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The classes an entry of the menu carries: its highlight, and the screens it is not shown on, taken only from the
 * breakpoint set of the store view's theme family; and the classes of its title: a link that leads outside the shop,
 * and an icon or a picture that stands above the title; and of the "All …" link a block ends with, which is marked when
 * the head of its panel is the same link already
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
                ['family' => ['phone', 'wide'], 'other' => ['huge']],
                'family',
                'mm__item mm-hide-phone mm-hide-wide',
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

    /**
     * @return array<string, array{bool, string, bool, string, string}>
     */
    public static function titles(): array
    {
        $above = WrittenDesignInterface::ICON_ABOVE;
        $before = WrittenDesignInterface::ICON_BEFORE;

        return [
            'a title that links nowhere' => [false, '', false, $before, 'mm__link'],
            'a link that leads outside the shop' => [true, '', false, $before, 'mm__link mm__link--ext'],
            'an icon above the title' => [false, 'local_offer', false, $above, 'mm__link mm__link--above'],
            'a picture above the title' => [false, '', true, $above, 'mm__link mm__link--above'],
            'an icon before the title' => [false, 'local_offer', false, $before, 'mm__link'],
            'above the title, with nothing to show there' => [false, '', false, $above, 'mm__link'],
        ];
    }

    #[DataProvider('titles')]
    public function testATitleIsMarkedForALinkOutsideTheShopAndForAnIconOrPictureAboveIt(
        bool $external,
        string $icon,
        bool $picture,
        string $place,
        string $classes
    ): void {
        $written = new WrittenFactoryFake();
        $link = $external ? $written->link('https://elsewhere.test/', true) : null;
        $entry = $written->entry(
            'k',
            'p',
            'Sale',
            $link,
            design: $written->design(
                [],
                $icon,
                $picture ? $written->picture('https://shop.test/media/p.jpg', '', 44, 44, '') : null,
                $place
            )
        );

        self::assertSame($classes, (new EntryClasses())->ofTitle($entry, $link));
    }

    /**
     * @return array<string, array{string|null, string}>
     */
    public static function heads(): array
    {
        return [
            'the head of the panel leads there too' => ['https://shop.test/bags.html', 'mm__more mm__more--same'],
            'the head of the panel leads elsewhere' => ['https://shop.test/women.html', 'mm__more'],
            'the panel has no link in its head' => [null, 'mm__more'],
        ];
    }

    #[DataProvider('heads')]
    public function testTheAllLinkOfABlockIsMarkedWhenTheHeadOfItsPanelIsThatLinkAlready(
        ?string $head,
        string $classes
    ): void {
        $written = new WrittenFactoryFake();

        self::assertSame($classes, (new EntryClasses())->ofAllLink(
            $written->link('https://shop.test/bags.html', false, 'c7'),
            $head === null ? null : $written->link($head, false, 'c1')
        ));
    }
}
