<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Render\Product;

use Hryvinskyi\MegaMenuFrontend\Model\Render\Product\Adapter\IndexedColoursReader;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PanelShop as Shop;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\Catalog\Model\Product\Action as ProductAction;
use Magento\Catalog\Test\Fixture\MultiselectAttribute as MultiselectAttributeFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Store\Model\Store;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The colours of products read from the shop's own index of attribute values
 */
#[DbIsolation(true)]
class IndexedColoursReaderTest extends TestCase
{
    private const ATTRIBUTE = 'mm_card_colour';

    #[
        DataFixture(
            MultiselectAttributeFixture::class,
            ['attribute_code' => self::ATTRIBUTE, 'is_filterable' => true, 'options' => ['Olive', 'Sand']],
            as: 'colour'
        ),
        DataFixture(ProductFixture::class, as: 'satchel'),
        DataFixture(ProductFixture::class, as: 'plain'),
        DataFixture(ProductFixture::class, as: 'tote'),
    ]
    public function testAProductHasTheColoursOfItsIndexUnderTheNamesOfTheStoreView(): void
    {
        $olive = Shop::number('colour', 'Olive');
        $sand = Shop::number('colour', 'Sand');
        $this->nameInStoreView($olive, 'Olivgrün');
        $products = [Shop::id('satchel'), Shop::id('plain'), Shop::id('tote')];
        $values = Menus::get(ProductAction::class);
        foreach (['satchel' => (string)$olive, 'tote' => $olive . ',' . $sand] as $product => $colours) {
            $values->updateAttributes([Shop::id($product)], [self::ATTRIBUTE => $colours], Store::DEFAULT_STORE_ID);
        }
        Menus::get(IndexerRegistry::class)->get('catalog_product_attribute')->reindexList($products);

        $colours = $this->reader(self::ATTRIBUTE)->read($products, Menus::STORE_VIEW);
        sort($colours[Shop::id('tote')]);

        self::assertSame(
            [
                'products' => [Shop::id('satchel'), Shop::id('tote')],
                'one' => ['Olivgrün'],
                'two' => ['Olivgrün', 'Sand'],
            ],
            [
                'products' => array_values(array_intersect($products, array_keys($colours))),
                'one' => $colours[Shop::id('satchel')],
                'two' => $colours[Shop::id('tote')],
            ]
        );
    }

    #[DataFixture(ProductFixture::class, as: 'tote')]
    public function testInAShopWithoutTheAttributeNoProductHasAColour(): void
    {
        self::assertSame([], $this->reader('mm_no_such_colour')->read([Shop::id('tote')], Menus::STORE_VIEW));
    }

    private function reader(string $attributeCode): IndexedColoursReader
    {
        return Menus::create(IndexedColoursReader::class, ['attributeCode' => $attributeCode]);
    }

    /**
     * Give an option of the attribute a name of its own in the store view
     */
    private function nameInStoreView(int $optionId, string $label): void
    {
        $resource = Menus::get(ResourceConnection::class);
        $resource->getConnection()->insert(
            $resource->getTableName('eav_attribute_option_value'),
            ['option_id' => $optionId, 'store_id' => Menus::STORE_VIEW, 'value' => $label]
        );
    }
}
