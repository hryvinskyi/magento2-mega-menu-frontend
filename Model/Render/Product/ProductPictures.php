<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\Product;

use Magento\Catalog\Block\Product\ImageFactory;
use Magento\Catalog\Model\Product;

/**
 * The picture of a product card, from the platform's product image builder
 *
 * Its size and the product image it uses are the image id of this module in `etc/view.xml`, which a theme may
 * change the way it changes any product image of the catalogue; a product without a picture gets the platform's
 * placeholder.
 */
class ProductPictures
{
    public const IMAGE_ID = 'hryvinskyi_mega_menu_product';

    /**
     * @param ImageFactory $images
     */
    public function __construct(
        private readonly ImageFactory $images
    ) {
    }

    /**
     * Get the picture of a product
     *
     * @param Product $product
     * @return array{url: string, width: int, height: int, alt: string}
     */
    public function of(Product $product): array
    {
        $image = $this->images->create($product, self::IMAGE_ID);

        return [
            'url' => $this->text($image->getData('image_url')),
            'width' => (int)$this->text($image->getData('width')),
            'height' => (int)$this->text($image->getData('height')),
            'alt' => $this->text($image->getData('label')),
        ];
    }

    /**
     * A value the image builder gives as text or as a number
     *
     * @param mixed $value
     * @return string
     */
    private function text(mixed $value): string
    {
        return is_string($value) || is_int($value) || is_float($value) ? (string)$value : '';
    }
}
