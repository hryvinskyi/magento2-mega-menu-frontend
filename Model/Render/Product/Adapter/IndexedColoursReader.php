<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\Product\Adapter;

use Hryvinskyi\MegaMenuFrontend\Model\Render\Product\ProductColoursReaderInterface;
use Magento\Catalog\Api\ProductAttributeRepositoryInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\Store;

/**
 * Reads the colours from the store view's index of attribute values, with one query for all the products
 *
 * The index holds a composite product under its own id with the values of the products it is made of, so a product
 * that comes in four colours has four. A colour goes by its option's label in the store view, else by the default
 * one. A shop without the attribute, or one whose attribute is neither filterable nor searchable and so is not
 * indexed, has products with no colours.
 */
class IndexedColoursReader implements ProductColoursReaderInterface
{
    /**
     * @param ResourceConnection $resource
     * @param ProductAttributeRepositoryInterface $attributes
     * @param string $attributeCode The product attribute that holds the colour
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly ProductAttributeRepositoryInterface $attributes,
        private readonly string $attributeCode
    ) {
    }

    /**
     * @inheritDoc
     */
    public function read(array $productIds, int $storeId): array
    {
        $attributeId = $this->attributeId();
        if ($productIds === [] || $attributeId === null) {
            return [];
        }
        $colours = [];
        $rows = $this->resource->getConnection()->fetchAll($this->select($productIds, $storeId, $attributeId));
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $productId = $row['product_id'] ?? null;
            $label = $row['label'] ?? null;
            if (is_numeric($productId) && is_string($label) && $label !== '') {
                $colours[(int)$productId][] = $label;
            }
        }

        return $colours;
    }

    /**
     * The id of the attribute that holds the colour
     *
     * @return int|null Null when the shop has no such attribute
     */
    private function attributeId(): ?int
    {
        try {
            $id = $this->attributes->get($this->attributeCode)->getAttributeId();
        } catch (NoSuchEntityException) {
            return null;
        }

        return is_numeric($id) ? (int)$id : null;
    }

    /**
     * Each product with each of its colours, once
     *
     * @param list<int> $productIds
     * @param int $storeId
     * @param int $attributeId
     * @return Select
     */
    private function select(array $productIds, int $storeId, int $attributeId): Select
    {
        $connection = $this->resource->getConnection();
        $labels = $this->resource->getTableName('eav_attribute_option_value');

        return $connection->select()
            ->distinct()
            ->from(
                ['value' => $this->resource->getTableName('catalog_product_index_eav')],
                ['product_id' => 'entity_id', 'option_id' => 'value']
            )
            ->join(
                ['fallback' => $labels],
                'fallback.option_id = value.value AND fallback.store_id = ' . Store::DEFAULT_STORE_ID,
                []
            )
            ->joinLeft(
                ['own' => $labels],
                $connection->quoteInto('own.option_id = value.value AND own.store_id = ?', $storeId),
                ['label' => $connection->getIfNullSql('own.value', 'fallback.value')]
            )
            ->where('value.entity_id IN (?)', $productIds)
            ->where('value.attribute_id = ?', $attributeId)
            ->where('value.store_id = ?', $storeId);
    }
}
