<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render\Product;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenTabInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuBlocks;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Product\ShownProducts;
use Magento\Catalog\Model\Product;
use PHPUnit\Framework\TestCase;

/**
 * The products of the products blocks of one printed menu: read together, once, wherever in the menu the blocks
 * stand, and handed to each block in the order it names them, without those that can no longer be shown
 */
class ShownProductsTest extends TestCase
{
    private const STORE_VIEW = 2;
    private const CUSTOMER_GROUP = 1;

    /**
     * @var array<int, Product>
     */
    private array $products = [];

    public function testEveryProductsBlockOfAPrintIsReadInOneGoAndEachShowsItsOwnProductsInItsOwnOrder(): void
    {
        $inPanel = $this->block('b_panel', 'products', [5, 3]);
        $inFirstTab = $this->block('b_tab@1', 'products', [7, 5]);
        $inSecondTab = $this->block('b_tab@2', 'products', [9, 8]);
        $inDropdown = $this->block('b_deep', 'products', [11]);
        $menu = $this->menu([
            $this->entry($this->submenu([$this->column([$inPanel, $this->block('b_links', 'links', [99])])], [])),
            $this->entry($this->submenu([], [$this->tab([$this->column([$inFirstTab])]), $this->tab([
                $this->column([$inSecondTab]),
            ])])),
            $this->entry($this->dropdown([$this->entry($this->submenu([$this->column([$inDropdown])], []))])),
        ]);
        $reader = $this->reader([5, 3, 7, 9, 11]);
        $shown = new ShownProducts($reader, new RecordingColoursReader(), new MenuBlocks());

        $printed = [
            'in a panel' => $this->ids($shown->of($menu, $inPanel, self::CUSTOMER_GROUP)),
            'in the first tab' => $this->ids($shown->of($menu, $inFirstTab, self::CUSTOMER_GROUP)),
            'in the second tab, without a product that can no longer be shown' => $this->ids(
                $shown->of($menu, $inSecondTab, self::CUSTOMER_GROUP)
            ),
            'in the panel of an entry of a dropdown' => $this->ids(
                $shown->of($menu, $inDropdown, self::CUSTOMER_GROUP)
            ),
        ];

        self::assertSame(
            [
                'printed' => [
                    'in a panel' => [5, 3],
                    'in the first tab' => [7, 5],
                    'in the second tab, without a product that can no longer be shown' => [9],
                    'in the panel of an entry of a dropdown' => [11],
                ],
                'reads' => [[[5, 3, 7, 9, 8, 11], self::STORE_VIEW, self::CUSTOMER_GROUP]],
            ],
            ['printed' => $printed, 'reads' => $reader->reads]
        );
    }

    public function testAnotherPrintReadsItsOwnProductsAgain(): void
    {
        $block = $this->block('b_panel', 'products', [5]);
        $first = $this->menu([$this->entry($this->submenu([$this->column([$block])], []))]);
        $second = $this->menu([$this->entry($this->submenu([$this->column([$block])], []))]);
        $reader = $this->reader([5]);
        $shown = new ShownProducts($reader, new RecordingColoursReader(), new MenuBlocks());

        $shown->of($first, $block, self::CUSTOMER_GROUP);
        $shown->of($first, $block, self::CUSTOMER_GROUP);
        $shown->of($second, $block, self::CUSTOMER_GROUP);

        self::assertCount(2, $reader->reads);
    }

    public function testTheColoursOfAPrintsProductsAreReadInOneGoForTheProductsThatCanBeShown(): void
    {
        $first = $this->block('b_first', 'products', [5, 8]);
        $second = $this->block('b_second', 'products', [7]);
        $menu = $this->menu([$this->entry($this->submenu([$this->column([$first, $second])], []))]);
        $colours = new RecordingColoursReader([5 => ['Olive', 'Sand'], 7 => ['Black']]);
        $shown = new ShownProducts($this->reader([5, 7]), $colours, new MenuBlocks());

        $read = [
            $shown->coloursOf($menu, $first, self::CUSTOMER_GROUP),
            $shown->coloursOf($menu, $second, self::CUSTOMER_GROUP),
        ];

        self::assertSame(
            [
                'colours by product' => array_fill(0, 2, [5 => ['Olive', 'Sand'], 7 => ['Black']]),
                'reads' => [[[5, 7], self::STORE_VIEW]],
            ],
            ['colours by product' => $read, 'reads' => $colours->reads]
        );
    }

    /**
     * A reader that answers with the products of these ids and records what it is asked
     *
     * @param list<int> $existing
     */
    private function reader(array $existing): RecordingProductsReader
    {
        foreach ($existing as $id) {
            $this->products[$id] = $this->createConfiguredStub(Product::class, ['getId' => $id]);
        }

        return new RecordingProductsReader($this->products);
    }

    /**
     * @param list<Product> $products
     * @return list<int>
     */
    private function ids(array $products): array
    {
        return array_map(static fn (Product $product): int => (int)$product->getId(), $products);
    }

    /**
     * @param list<WrittenEntryInterface> $entries
     */
    private function menu(array $entries): WrittenMenuInterface
    {
        return $this->createConfiguredStub(WrittenMenuInterface::class, [
            'getHead' => $this->createConfiguredStub(WrittenHeadInterface::class, ['getStoreId' => self::STORE_VIEW]),
            'getEntries' => $entries,
        ]);
    }

    private function entry(WrittenSubmenuInterface $submenu): WrittenEntryInterface
    {
        return $this->createConfiguredStub(WrittenEntryInterface::class, ['getSubmenu' => $submenu]);
    }

    /**
     * @param list<WrittenEntryInterface> $entries
     */
    private function dropdown(array $entries): WrittenSubmenuInterface
    {
        return $this->createConfiguredStub(WrittenSubmenuInterface::class, [
            'getEntries' => $entries,
            'getColumns' => [],
            'getTabs' => [],
        ]);
    }

    /**
     * @param list<WrittenColumnInterface> $columns
     * @param list<WrittenTabInterface> $tabs
     */
    private function submenu(array $columns, array $tabs): WrittenSubmenuInterface
    {
        return $this->createConfiguredStub(WrittenSubmenuInterface::class, [
            'getEntries' => [],
            'getColumns' => $columns,
            'getTabs' => $tabs,
        ]);
    }

    /**
     * @param list<WrittenColumnInterface> $columns
     */
    private function tab(array $columns): WrittenTabInterface
    {
        return $this->createConfiguredStub(WrittenTabInterface::class, ['getColumns' => $columns]);
    }

    /**
     * @param list<WrittenBlockInterface> $blocks
     */
    private function column(array $blocks): WrittenColumnInterface
    {
        return $this->createConfiguredStub(WrittenColumnInterface::class, ['getBlocks' => $blocks]);
    }

    /**
     * @param list<int> $ids
     */
    private function block(string $key, string $kind, array $ids): WrittenBlockInterface
    {
        return $this->createConfiguredStub(WrittenBlockInterface::class, [
            'getKey' => $key,
            'getKind' => $kind,
            'getValues' => ['source' => 'new', 'ids' => $ids],
        ]);
    }
}
