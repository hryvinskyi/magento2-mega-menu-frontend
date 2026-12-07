<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\ViewModel\Block;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Product\ProductPictures;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Product\ProductPrices;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Product\ShownProducts;
use Hryvinskyi\MegaMenuFrontend\Model\Render\RenderedRequest;
use Hryvinskyi\MegaMenuFrontend\Api\BlockViewInterface;
use Magento\Catalog\Model\Product;

/**
 * Product cards: the picture, the name and the price of each product a products block names, each a link to the
 * product
 *
 * The written menu holds the products' ids only; the products are read when the menu is printed, all of a print's
 * products blocks together, and their prices are the visitor's own. What such a block prints therefore depends on
 * who is looking, and the menu's cached copy is kept per vary string of the HTTP context.
 */
class ProductsRenderer extends TemplateBlockRenderer
{
    /**
     * @param ShownProducts $shown
     * @param ProductPrices $prices
     * @param ProductPictures $pictures
     * @param RenderedRequest $request
     * @param string $kind
     * @param string $template
     */
    public function __construct(
        private readonly ShownProducts $shown,
        private readonly ProductPrices $prices,
        private readonly ProductPictures $pictures,
        private readonly RenderedRequest $request,
        string $kind,
        string $template
    ) {
        parent::__construct($kind, $template);
    }

    /**
     * @inheritDoc
     */
    public function variesByCustomer(): bool
    {
        return true;
    }

    /**
     * Get the products a block shows, for the visitor's customer group
     *
     * @param WrittenBlockInterface $part
     * @param BlockViewInterface $view
     * @return list<Product> In the order the block names them
     */
    public function getProducts(WrittenBlockInterface $part, BlockViewInterface $view): array
    {
        return $this->shown->of($view->getMenu(), $part, $this->request->customerGroupId());
    }

    /**
     * Get a product's price as the shop prints it in a list
     *
     * @param Product $product
     * @param WrittenBlockInterface $part The block that shows it
     * @param BlockViewInterface $view
     * @return string HTML
     */
    public function getPrice(Product $product, WrittenBlockInterface $part, BlockViewInterface $view): string
    {
        return $this->prices->of($product, '-' . $view->getBlockName($part));
    }

    /**
     * Get the attributes of a product's picture
     *
     * @param Product $product
     * @param BlockViewInterface $view
     * @return array<string, string> Attribute name → value, not yet escaped
     */
    public function getPicture(Product $product, BlockViewInterface $view): array
    {
        $picture = $this->pictures->of($product);

        return $view->getPictureAttributes($picture['url'], '', $picture['width'], $picture['height'], $picture['alt']);
    }
}
