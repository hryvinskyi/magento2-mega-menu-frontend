<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Check\Adapter;

use Hryvinskyi\MegaMenuFrontend\Model\Check\PictureBytesInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\ReadInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Weighs a picture by its file in the media folder
 *
 * The catalogue makes a resized copy of a product's picture when a visitor first asks for it, or, where a shop resizes
 * pictures as they are sent, never. Nothing is resized here: a copy that is not there is taken for the share of its
 * source that its pixels are, and for no more than the source, since a copy is not made larger. A picture outside the
 * media folder, such as the placeholder of a product without one, weighs nothing.
 */
class MediaPictureBytes implements PictureBytesInterface
{
    /**
     * A resized copy of a product's picture, below the media folder, and the picture it is made of
     */
    private const COPY = '#^catalog/product/cache/[^/]+/(.+)$#';
    private const SOURCE = 'catalog/product/$1';

    /**
     * @param Filesystem $filesystem
     * @param StoreManagerInterface $stores
     */
    public function __construct(
        private readonly Filesystem $filesystem,
        private readonly StoreManagerInterface $stores
    ) {
    }

    /**
     * @inheritDoc
     */
    public function of(string $url, int $width, int $height, int $storeId): int
    {
        $media = $this->filesystem->getDirectoryRead(DirectoryList::MEDIA);
        // The media folder reports a file it cannot read with exceptions of every kind; each means nothing to weigh.
        try {
            [$path, $resizedAsSent] = $this->pathOf($url, $storeId);
            if ($path === '') {
                return 0;
            }
            if (!$resizedAsSent && $media->isFile($path)) {
                return $this->sizeOf($media, $path);
            }
            $source = (string)preg_replace(self::COPY, self::SOURCE, $path);

            return $media->isFile($source) ? $this->shareOf($media, $source, $width * $height) : 0;
        } catch (\Exception) {
            return 0;
        }
    }

    /**
     * Where the file of an address is below the media folder
     *
     * @param string $url
     * @param int $storeId
     * @return array{string, bool} '' for an address outside the folder; and whether the address says the size to send
     *     the picture in, so that the file is its source
     * @throws \Magento\Framework\Exception\NoSuchEntityException When there is no such store view
     */
    private function pathOf(string $url, int $storeId): array
    {
        $store = $this->stores->getStore($storeId);
        if (!$store instanceof Store) {
            return ['', false];
        }
        foreach ([true, false] as $secure) {
            $base = $store->getBaseUrl(UrlInterface::URL_TYPE_MEDIA, $secure);
            if ($base !== '' && str_starts_with($url, $base)) {
                $parts = explode('?', substr($url, strlen($base)), 2);

                return [$parts[0], isset($parts[1])];
            }
        }

        return ['', false];
    }

    /**
     * What a file weighs
     *
     * @param ReadInterface $media
     * @param string $path
     * @return int
     * @throws \Magento\Framework\Exception\LocalizedException When the file cannot be read
     */
    private function sizeOf(ReadInterface $media, string $path): int
    {
        $bytes = $media->stat($path)['size'] ?? 0;

        return is_int($bytes) ? $bytes : 0;
    }

    /**
     * What a copy of so many pixels would weigh, by the pixels of its source
     *
     * @param ReadInterface $media
     * @param string $source
     * @param int $pixels 0 when the size of the copy is not known: it is then taken for the source
     * @return int
     * @throws \Magento\Framework\Exception\LocalizedException When the source cannot be read
     */
    private function shareOf(ReadInterface $media, string $source, int $pixels): int
    {
        $bytes = $this->sizeOf($media, $source);
        $size = $pixels === 0 ? false : getimagesizefromstring($media->readFile($source));
        $sourcePixels = $size === false ? 0 : $size[0] * $size[1];

        return $sourcePixels === 0 ? $bytes : (int)round($bytes * min(1, $pixels / $sourcePixels));
    }
}
