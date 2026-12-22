<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\Product;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuBlocks;
use Magento\Catalog\Model\Product;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

/**
 * The products the products blocks of one printed menu show
 *
 * The first block asked for makes one read of the products of every block of its kind in the menu — a tabbed
 * submenu can hold such a block in every tab — and each block then gets its products in the order it names them,
 * without those that can no longer be shown. The colours of all of them are read together too, the first time a
 * block asks for them. Both reads are kept for the menu being printed, so the next print, of another menu or of the
 * same menu in another request, reads its own.
 */
class ShownProducts implements ResetAfterRequestInterface
{
    private const IDS = 'ids';

    /**
     * @var WrittenMenuInterface|null The menu the products were read for
     */
    private ?WrittenMenuInterface $menu = null;

    /**
     * @var int|null The customer group the products were read for
     */
    private ?int $customerGroupId = null;

    /**
     * @var array<int, Product>
     */
    private array $products = [];

    /**
     * @var array<int, list<string>>|null By product id; null until a block asks for them
     */
    private ?array $colours = null;

    /**
     * @param ProductsReaderInterface $reader
     * @param ProductColoursReaderInterface $coloursReader
     * @param MenuBlocks $blocks
     */
    public function __construct(
        private readonly ProductsReaderInterface $reader,
        private readonly ProductColoursReaderInterface $coloursReader,
        private readonly MenuBlocks $blocks
    ) {
    }

    /**
     * Get the products a block shows
     *
     * @param WrittenMenuInterface $menu The menu being printed
     * @param WrittenBlockInterface $block A block of the menu
     * @param int $customerGroupId The group whose prices are printed
     * @return list<Product> In the order the block names them
     */
    public function of(WrittenMenuInterface $menu, WrittenBlockInterface $block, int $customerGroupId): array
    {
        $products = $this->productsOf($menu, $block->getKind(), $customerGroupId);
        $shown = [];
        foreach ($this->idsOf($block) as $id) {
            if (isset($products[$id])) {
                $shown[] = $products[$id];
            }
        }

        return $shown;
    }

    /**
     * Get the colours of the products the print shows
     *
     * @param WrittenMenuInterface $menu The menu being printed
     * @param WrittenBlockInterface $block A block of the menu
     * @param int $customerGroupId The group whose prices are printed
     * @return array<int, list<string>> By product id, the names of its colours; a product with none is left out
     */
    public function coloursOf(WrittenMenuInterface $menu, WrittenBlockInterface $block, int $customerGroupId): array
    {
        $products = $this->productsOf($menu, $block->getKind(), $customerGroupId);

        return $this->colours ??= $products === []
            ? []
            : $this->coloursReader->read(array_keys($products), $menu->getHead()->getStoreId());
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->menu = null;
        $this->customerGroupId = null;
        $this->products = [];
        $this->colours = null;
    }

    /**
     * The products of every block of a kind in the menu, read once for the print
     *
     * @param WrittenMenuInterface $menu
     * @param string $kind
     * @param int $customerGroupId
     * @return array<int, Product> By id
     */
    private function productsOf(WrittenMenuInterface $menu, string $kind, int $customerGroupId): array
    {
        if ($menu !== $this->menu || $customerGroupId !== $this->customerGroupId) {
            $this->menu = $menu;
            $this->customerGroupId = $customerGroupId;
            $this->products = $this->read($menu, $kind, $customerGroupId);
            $this->colours = null;
        }

        return $this->products;
    }

    /**
     * Read the products of every block of a kind in the menu
     *
     * @param WrittenMenuInterface $menu
     * @param string $kind
     * @param int $customerGroupId
     * @return array<int, Product>
     */
    private function read(WrittenMenuInterface $menu, string $kind, int $customerGroupId): array
    {
        $ids = [];
        foreach ($this->blocks->ofKind($menu, $kind) as $block) {
            $ids = [...$ids, ...$this->idsOf($block)];
        }

        return $ids === []
            ? []
            : $this->reader->read(array_values(array_unique($ids)), $menu->getHead()->getStoreId(), $customerGroupId);
    }

    /**
     * The ids of the products a block names, best first
     *
     * @param WrittenBlockInterface $block
     * @return list<int>
     */
    private function idsOf(WrittenBlockInterface $block): array
    {
        $named = $block->getValues()[self::IDS] ?? [];

        return is_array($named) ? array_values(array_filter($named, 'is_int')) : [];
    }
}
