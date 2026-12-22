<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render\Product;

use Hryvinskyi\MegaMenuFrontend\Model\Render\Product\ProductColoursReaderInterface;

/**
 * A reader that answers with the colours it was given and records what it is asked
 */
class RecordingColoursReader implements ProductColoursReaderInterface
{
    /**
     * @var list<array{list<int>, int}>
     */
    public array $reads = [];

    /**
     * @param array<int, list<string>> $colours By product id
     */
    public function __construct(private readonly array $colours = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function read(array $productIds, int $storeId): array
    {
        $this->reads[] = [$productIds, $storeId];

        return array_intersect_key($this->colours, array_flip($productIds));
    }
}
