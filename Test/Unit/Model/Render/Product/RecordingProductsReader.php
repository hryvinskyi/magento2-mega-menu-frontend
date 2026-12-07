<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render\Product;

use Hryvinskyi\MegaMenuFrontend\Model\Render\Product\ProductsReaderInterface;
use Magento\Catalog\Model\Product;

/**
 * A reader that answers with the products it was given and records what it is asked
 */
class RecordingProductsReader implements ProductsReaderInterface
{
    /**
     * @var list<array{list<int>, int, int}>
     */
    public array $reads = [];

    /**
     * @param array<int, Product> $products By id
     */
    public function __construct(private readonly array $products)
    {
    }

    /**
     * @inheritDoc
     */
    public function read(array $ids, int $storeId, int $customerGroupId): array
    {
        $this->reads[] = [$ids, $storeId, $customerGroupId];

        return array_intersect_key($this->products, array_flip($ids));
    }
}
