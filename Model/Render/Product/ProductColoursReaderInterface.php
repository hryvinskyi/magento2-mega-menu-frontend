<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\Product;

/**
 * Reads the colours the products of a menu come in, as a store view names them
 */
interface ProductColoursReaderInterface
{
    /**
     * Read the colours of products, in one read
     *
     * @param list<int> $productIds
     * @param int $storeId
     * @return array<int, list<string>> By product id, the names of the product's colours; a product with none is left
     *                                  out
     */
    public function read(array $productIds, int $storeId): array;
}
