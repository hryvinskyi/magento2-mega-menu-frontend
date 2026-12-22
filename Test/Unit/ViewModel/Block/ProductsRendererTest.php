<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\ViewModel\Block;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuFrontend\Api\BlockViewInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Product\ProductPictures;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Product\ProductPrices;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Product\ShownProducts;
use Hryvinskyi\MegaMenuFrontend\ViewModel\Block\ProductsRenderer;
use Magento\Catalog\Model\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What a product card says about the product's colours beside its price: the name of its only one, the number of
 * several, and nothing for a product with none
 */
class ProductsRendererTest extends TestCase
{
    private const PRODUCT = 5;

    /**
     * @return array<string, array{array<int, list<string>>, string}>
     */
    public static function colours(): array
    {
        return [
            'one' => [[self::PRODUCT => ['Olive']], 'Olive'],
            'several' => [[self::PRODUCT => ['Olive', 'Sand']], '2 colours'],
            'none' => [[], ''],
        ];
    }

    /**
     * @param array<int, list<string>> $colours
     */
    #[DataProvider('colours')]
    public function testACardNamesItsProductsOnlyColourAndCountsSeveral(array $colours, string $expected): void
    {
        $renderer = new ProductsRenderer(
            $this->createConfiguredStub(ShownProducts::class, ['coloursOf' => $colours]),
            $this->createStub(ProductPrices::class),
            $this->createStub(ProductPictures::class),
            'products',
            'Vendor_Module::products.phtml'
        );

        self::assertSame($expected, $renderer->getColours(
            $this->createConfiguredStub(Product::class, ['getId' => self::PRODUCT]),
            $this->createStub(WrittenBlockInterface::class),
            $this->createConfiguredStub(BlockViewInterface::class, [
                'getMenu' => $this->createStub(WrittenMenuInterface::class),
            ])
        ));
    }
}
