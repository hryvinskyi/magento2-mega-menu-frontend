<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture;

use Hryvinskyi\CategoryAvailability\Api\AvailabilityRefreshInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\DataObject;
use Magento\Framework\Filesystem;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Model\AbstractModel;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;

/**
 * What a menu's panels are written from in a test: the catalogue made ready the way the shop's indexers and its
 * nightly count make it, and pictures put in the shop's media folder for banners
 */
class PanelShop
{
    private const PICTURES = 'mega_menu/mm-test-';

    /**
     * The folders of pictures made for the test, in the media folder
     *
     * @var list<string>
     */
    private static array $folders = [];

    /**
     * Index categories and products as the shop's indexers would after they were saved, and count what each
     * category has to buy
     *
     * @param list<int> $categoryIds
     * @param list<int> $productIds
     * @return void
     */
    public static function ready(array $categoryIds, array $productIds): void
    {
        $indexers = PublishedMenus::get(IndexerRegistry::class);
        $indexers->get('catalog_category_product')->reindexList($categoryIds);
        if ($productIds !== []) {
            foreach (['catalog_product_category', 'catalog_product_attribute', 'catalog_product_price'] as $indexer) {
                $indexers->get($indexer)->reindexList($productIds);
            }
        }
        PublishedMenus::get(AvailabilityRefreshInterface::class)->refreshAll();
    }

    /**
     * Put a picture of a size into a folder of the test's own below the menu's folder of the media folder
     *
     * @param int $width
     * @param int $height
     * @return string Its path in the media folder
     */
    public static function picture(int $width, int $height): string
    {
        $media = PublishedMenus::get(Filesystem::class)->getDirectoryWrite(DirectoryList::MEDIA);
        $folder = self::PICTURES . bin2hex(random_bytes(6));
        $media->create($folder);
        self::$folders[] = $folder;
        $path = $folder . '/banner.jpg';
        $image = imagecreatetruecolor(max(1, $width), max(1, $height));
        if ($image === false) {
            throw new \LogicException('No picture could be made.');
        }
        imagejpeg($image, $media->getAbsolutePath($path));

        return $path;
    }

    /**
     * Remove the pictures made for the test
     *
     * @return void
     */
    public static function removePictures(): void
    {
        $media = PublishedMenus::get(Filesystem::class)->getDirectoryWrite(DirectoryList::MEDIA);
        foreach (self::$folders as $folder) {
            $media->delete($folder);
        }
        self::$folders = [];
    }

    /**
     * Get the id of what a data fixture made
     *
     * @param string $fixture
     * @return int
     */
    public static function id(string $fixture): int
    {
        $object = DataFixtureStorageManager::getStorage()->get($fixture);
        if (!$object instanceof AbstractModel || !is_numeric($object->getId())) {
            throw new \LogicException(sprintf('The fixture %s made nothing with an id.', $fixture));
        }

        return (int)$object->getId();
    }

    /**
     * Get a value of what a data fixture made that is a number, such as an option of an attribute
     *
     * @param string $fixture
     * @param string $key
     * @return int
     */
    public static function number(string $fixture, string $key): int
    {
        $object = DataFixtureStorageManager::getStorage()->get($fixture);
        if (!$object instanceof DataObject || !is_numeric($object->getData($key))) {
            throw new \LogicException(sprintf('The fixture %s holds no number %s.', $fixture, $key));
        }

        return (int)$object->getData($key);
    }
}
