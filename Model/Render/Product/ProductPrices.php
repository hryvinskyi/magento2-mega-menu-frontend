<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\Product;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Framework\Pricing\Render;
use Magento\Framework\View\LayoutInterface;

/**
 * Prints a product's price with the platform's own price renderer, so a price in the menu agrees with the price
 * the rest of the shop prints
 *
 * The renderer is the layout block the platform's product lists use. Only pages whose layout names it have it: the
 * menu is printed on every page, and under a page cache that includes fragments in a request of its own, so when
 * the layout lacks it, it is created the way the platform's own product list widget creates it. The ids of the price
 * boxes end with the suffix given, so a product the page also lists does not put an element id in the page twice.
 *
 * The price is that of the customer group given, whoever is looking.
 */
class ProductPrices
{
    private const RENDERER = 'product.price.render.default';
    private const PRICE_HANDLE = 'catalog_product_prices';

    /**
     * @param LayoutInterface $layout
     * @param PricedGroup $priced
     */
    public function __construct(
        private readonly LayoutInterface $layout,
        private readonly PricedGroup $priced
    ) {
    }

    /**
     * Get the price of a product as the shop prints it in a list
     *
     * @param Product $product Loaded for the customer group
     * @param int $customerGroupId
     * @param string $idSuffix What the ids of its price boxes end with
     * @return string HTML
     */
    public function of(Product $product, int $customerGroupId, string $idSuffix): string
    {
        return $this->priced->during(
            $customerGroupId,
            fn (): string => (string)$this->renderer()->render(FinalPrice::PRICE_CODE, $product, [
                'zone' => Render::ZONE_ITEM_LIST,
                'price_id_suffix' => $idSuffix,
                'include_container' => true,
                'display_minimal_price' => true,
            ])
        );
    }

    /**
     * The layout's price renderer, created when the layout has none
     *
     * @return Render
     */
    private function renderer(): Render
    {
        $renderer = $this->layout->getBlock(self::RENDERER);
        if ($renderer instanceof Render) {
            return $renderer;
        }

        return $this->layout->createBlock(
            Render::class,
            self::RENDERER,
            ['data' => ['price_render_handle' => self::PRICE_HANDLE]]
        );
    }
}
