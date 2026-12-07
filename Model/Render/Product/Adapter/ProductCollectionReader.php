<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\Product\Adapter;

use Hryvinskyi\MegaMenuFrontend\Model\Render\Product\ProductsReaderInterface;
use Magento\Catalog\Model\Config as CatalogConfig;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\CatalogInventory\Helper\Stock;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads the products a menu prints with one collection, set up the way the platform's own product lists set theirs
 * up: the attributes a list shows, the store view's addresses, and the price data of the customer group
 *
 * The collection is restricted to the ids asked for, enabled and visible in the catalogue, and — through the
 * platform's stock filter, which follows the shop's setting — in stock where the shop hides products that are not.
 * Each product carries the customer group it is printed for, so its tier price is that group's whoever is signed
 * in to the session.
 */
class ProductCollectionReader implements ProductsReaderInterface
{
    private const PICTURE_ATTRIBUTES = ['small_image', 'small_image_label'];

    /**
     * @param CollectionFactory $collections
     * @param CatalogConfig $catalogConfig
     * @param Visibility $visibility
     * @param Stock $stock
     * @param StoreManagerInterface $stores
     */
    public function __construct(
        private readonly CollectionFactory $collections,
        private readonly CatalogConfig $catalogConfig,
        private readonly Visibility $visibility,
        private readonly Stock $stock,
        private readonly StoreManagerInterface $stores
    ) {
    }

    /**
     * @inheritDoc
     */
    public function read(array $ids, int $storeId, int $customerGroupId): array
    {
        if ($ids === []) {
            return [];
        }
        $websiteId = (int)$this->stores->getStore($storeId)->getWebsiteId();
        $collection = $this->collections->create();
        $collection->setStoreId($storeId)
            ->addStoreFilter($storeId)
            ->addIdFilter($ids)
            ->addAttributeToSelect([...$this->catalogConfig->getProductAttributes(), ...self::PICTURE_ATTRIBUTES])
            ->addAttributeToFilter('status', ['eq' => Status::STATUS_ENABLED])
            ->setVisibility($this->visibility->getVisibleInCatalogIds())
            ->addPriceData($customerGroupId, $websiteId)
            ->addUrlRewrite();
        $this->stock->addIsInStockFilterToCollection($collection);
        $collection->addTierPriceDataByGroupId($customerGroupId);
        $products = [];
        foreach ($collection->getItems() as $product) {
            if ($product instanceof Product) {
                $product->setData('customer_group_id', $customerGroupId);
                $products[(int)$product->getId()] = $product;
            }
        }

        return $products;
    }
}
