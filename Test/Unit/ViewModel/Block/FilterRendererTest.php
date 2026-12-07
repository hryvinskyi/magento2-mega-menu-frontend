<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\ViewModel\Block;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuFrontend\Api\BlockViewInterface;
use Hryvinskyi\MegaMenuFrontend\ViewModel\Block\FilterRenderer;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The swatch beside a filter link: a colour is shown as a colour, a picture of the media folder as a picture of a
 * swatch's size, and no swatch as nothing
 */
class FilterRendererTest extends TestCase
{
    private const STORE_VIEW = 2;
    private const MEDIA = 'https://shop.test/media/';

    /**
     * @return array<string, array{string, array{colour: string, picture: array<string, string>}}>
     */
    public static function swatches(): array
    {
        return [
            'a colour' => ['#a1b2c3', ['colour' => '#a1b2c3', 'picture' => []]],
            'a picture of the media folder' => [
                'attribute/swatch/r/e/red.png',
                [
                    'colour' => '',
                    'picture' => [
                        'class' => 'mm__swatch',
                        'src' => self::MEDIA . 'attribute/swatch/r/e/red.png',
                        'size' => '16x16',
                    ],
                ],
            ],
            'no swatch' => ['', ['colour' => '', 'picture' => []]],
        ];
    }

    /**
     * @param array{colour: string, picture: array<string, string>} $swatch
     */
    #[DataProvider('swatches')]
    public function testASwatchIsAColourOrAPictureOfTheMediaFolder(string $stored, array $swatch): void
    {
        $store = $this->createMock(Store::class);
        $store->method('getBaseUrl')->willReturnMap([[UrlInterface::URL_TYPE_MEDIA, null, self::MEDIA]]);
        $stores = $this->createMock(StoreManagerInterface::class);
        $stores->method('getStore')->willReturnMap([[self::STORE_VIEW, $store]]);
        $view = $this->createMock(BlockViewInterface::class);
        $view->method('getStoreId')->willReturn(self::STORE_VIEW);
        $view->method('getPictureAttributes')->willReturnCallback(
            static fn (string $url, string $url2x, int $width, int $height, string $alt): array => [
                'src' => $url,
                'size' => $width . 'x' . $height,
            ]
        );
        $entry = $this->createConfiguredStub(WrittenEntryInterface::class, ['getSwatch' => $stored]);

        self::assertSame(
            $swatch,
            (new FilterRenderer($stores, 'filter', 'Vendor_Module::filter.phtml'))->swatch($entry, $view)
        );
    }
}
