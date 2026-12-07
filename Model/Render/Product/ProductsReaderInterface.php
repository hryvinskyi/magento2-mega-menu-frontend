<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\Product;

use Magento\Catalog\Model\Product;

/**
 * Reads the products a menu prints, as the storefront shows them to a customer group
 */
interface ProductsReaderInterface
{
    /**
     * Read products by their ids, in one read
     *
     * @param list<int> $ids
     * @param int $storeId
     * @param int $customerGroupId The group whose prices are printed
     * @return array<int, Product> By id; only those that can still be shown in the store view: enabled, visible in
     *                             the catalogue and, where the shop hides them, in stock
     */
    public function read(array $ids, int $storeId, int $customerGroupId): array;
}
