<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Check\Adapter;

use Hryvinskyi\MegaMenuFrontend\Model\Check\Adapter\MediaPictureBytes;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\ReadInterface;
use Magento\Framework\Phrase;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A picture weighs what its file weighs in the media folder. A resized copy nobody has asked for yet is not made to be
 * weighed: it is taken for the share of its source that its pixels are, and never for more than the source
 */
class MediaPictureBytesTest extends TestCase
{
    private const STORE_VIEW = 2;
    private const SECURE = 'https://shop.test/media/';
    private const PLAIN = 'http://media.shop.test/';
    private const CACHE = 'catalog/product/cache/0123456789abcdef0123456789abcdef/';
    private const SOURCE_BYTES = 100_000;

    /**
     * @return array<string, array{string, int, int, int}> An address, the shown size, and what the picture weighs
     */
    public static function pictures(): array
    {
        return [
            'a file of the media folder' => [self::SECURE . 'mega_menu/cache/440x550/a.jpg', 440, 550, 40_000],
            'the same file at the address without encryption' => [
                self::PLAIN . 'mega_menu/cache/440x550/a.jpg', 440, 550, 40_000,
            ],
            'a resized copy that is there' => [self::SECURE . self::CACHE . 't/o/made.jpg', 20, 10, 7_000],
            'a resized copy nobody asked for yet' => [self::SECURE . self::CACHE . 't/o/tote.jpg', 20, 10, 25_000],
            'one to be shown larger than its source' => [
                self::SECURE . self::CACHE . 't/o/tote.jpg', 400, 200, self::SOURCE_BYTES,
            ],
            'one resized as it is sent' => [
                self::SECURE . 'catalog/product/t/o/tote.jpg?width=20&height=10', 20, 10, 25_000,
            ],
            'one whose shown size is not known' => [
                self::SECURE . self::CACHE . 't/o/tote.jpg', 0, 0, self::SOURCE_BYTES,
            ],
            'a copy whose source is gone' => [self::SECURE . self::CACHE . 'g/o/gone.jpg', 20, 10, 0],
            'a file outside the media folder' => ['https://shop.test/static/placeholder.jpg', 20, 10, 0],
        ];
    }

    /**
     * @param string $url
     * @param int $width
     * @param int $height
     * @param int $bytes
     */
    #[DataProvider('pictures')]
    public function testAPictureWeighsItsFileOrTheShareOfItsSourceItWouldBe(
        string $url,
        int $width,
        int $height,
        int $bytes
    ): void {
        self::assertSame($bytes, $this->bytes($this->media())->of($url, $width, $height, self::STORE_VIEW));
    }

    public function testAMediaFolderThatCannotBeReadWeighsNothing(): void
    {
        $media = $this->createStub(ReadInterface::class);
        $media->method('isFile')->willThrowException(new FileSystemException(new Phrase('No answer.')));

        self::assertSame(0, $this->bytes($media)->of(self::SECURE . 'a.jpg', 1, 1, self::STORE_VIEW));
    }

    /**
     * The check over a media folder, in a shop that serves it from another host without encryption
     *
     * @param ReadInterface $media
     * @return MediaPictureBytes
     */
    private function bytes(ReadInterface $media): MediaPictureBytes
    {
        $store = $this->createStub(Store::class);
        $store->method('getBaseUrl')->willReturnMap([
            [UrlInterface::URL_TYPE_MEDIA, true, self::SECURE],
            [UrlInterface::URL_TYPE_MEDIA, false, self::PLAIN],
        ]);
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturnMap([[self::STORE_VIEW, $store]]);

        return new MediaPictureBytes(
            $this->createConfiguredStub(Filesystem::class, ['getDirectoryRead' => $media]),
            $stores
        );
    }

    /**
     * A media folder with a banner made for a menu, a product's picture of 40 by 20 pixels, and one resized copy
     *
     * @return ReadInterface
     */
    private function media(): ReadInterface
    {
        $files = [
            'mega_menu/cache/440x550/a.jpg' => 40_000,
            self::CACHE . 't/o/made.jpg' => 7_000,
            'catalog/product/t/o/tote.jpg' => self::SOURCE_BYTES,
        ];
        $image = imagecreatetruecolor(40, 20);
        self::assertNotFalse($image);
        ob_start();
        imagepng($image);
        $picture = (string)ob_get_clean();
        $media = $this->createStub(ReadInterface::class);
        $media->method('isFile')->willReturnCallback(static fn (string $path): bool => isset($files[$path]));
        $media->method('stat')->willReturnCallback(static fn (string $path): array => ['size' => $files[$path] ?? 0]);
        $media->method('readFile')->willReturn($picture);

        return $media;
    }
}
