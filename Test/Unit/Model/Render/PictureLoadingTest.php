<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuLoadingInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PictureAttributes;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PictureLoading;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * When the pictures of a panel are requested, and what a picture's element carries
 *
 * With "when the panel first opens" — the menu's own choice, else the store view's setting — every picture is marked
 * for lazy loading, so a closed panel, which takes no part in layout, requests none; with "with the page" none is.
 * Every picture has its width and height, so nothing moves when it arrives, and is decoded apart from the page.
 */
class PictureLoadingTest extends TestCase
{
    private const STORE_VIEW = 3;

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function choices(): array
    {
        return [
            'the setting says when the panel opens' => ['', 'open', true],
            'the setting says with the page' => ['', 'page', false],
            "the menu's own choice, with the page, over the setting" => ['page', 'open', false],
            "the menu's own choice, when the panel opens, over the setting" => ['open', 'page', true],
        ];
    }

    #[DataProvider('choices')]
    public function testPicturesWaitForThePanelByTheMenusOwnChoiceElseTheStoreViewsSetting(
        string $menuChoice,
        string $setting,
        bool $lazy
    ): void {
        $config = $this->createMock(MenuLoadingInterface::class);
        $config->method('getPictures')->willReturnMap([[self::STORE_VIEW, $setting]]);
        $head = $this->createConfiguredStub(WrittenHeadInterface::class, [
            'getStoreId' => self::STORE_VIEW,
            'getPictures' => $menuChoice,
        ]);

        self::assertSame($lazy, (new PictureLoading($config))->isLazy($head));
    }

    /**
     * @return array<string, array{string, bool, array<string, string>}>
     */
    public static function pictures(): array
    {
        return [
            'with a file of twice the size, waiting for the panel' => [
                '/m/600x300/a.jpg',
                true,
                [
                    'src' => '/m/300x150/a.jpg',
                    'srcset' => '/m/600x300/a.jpg 2x',
                    'width' => '300',
                    'height' => '150',
                    'alt' => 'Summer',
                    'loading' => 'lazy',
                    'decoding' => 'async',
                ],
            ],
            'without one, with the page' => [
                '',
                false,
                [
                    'src' => '/m/300x150/a.jpg',
                    'width' => '300',
                    'height' => '150',
                    'alt' => 'Summer',
                    'decoding' => 'async',
                ],
            ],
        ];
    }

    /**
     * @param array<string, string> $attributes
     */
    #[DataProvider('pictures')]
    public function testAPictureHasItsSizeItsTwiceSizeFileWhenThereIsOneAndIsMarkedLazyOnlyWhenItWaits(
        string $url2x,
        bool $lazy,
        array $attributes
    ): void {
        self::assertSame(
            $attributes,
            (new PictureAttributes())->of('/m/300x150/a.jpg', $url2x, 300, 150, 'Summer', $lazy)
        );
    }
}
