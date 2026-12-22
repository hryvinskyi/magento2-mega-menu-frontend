<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Click;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuLookupInterface;

/** Finds the menu behind a message only after checking the independently cached fragments of the page that sent it. */
class CountedPage
{
    /**
     * @param MenuSwitchInterface $menus
     * @param ClickPolicy $policy
     * @param WrittenMenuLookupInterface $written
     */
    public function __construct(
        private readonly MenuSwitchInterface $menus,
        private readonly ClickPolicy $policy,
        private readonly WrittenMenuLookupInterface $written
    ) {
    }

    /**
     * Get the written menu the page shows, while its store counts and the visitor allows it.
     *
     * @param int $storeId
     * @param array<mixed> $data The fields menu, store, bar and panel say what the page shows
     * @return WrittenMenuInterface|null
     */
    public function menu(int $storeId, array $data): ?WrittenMenuInterface
    {
        $id = $data['menu'] ?? null;
        if (!is_int($id) || $id <= 0 || ($data['store'] ?? null) !== $storeId || !is_string($data['bar'] ?? null)
            || !array_key_exists('panel', $data) || !$this->policy->counts($storeId)
            || !$this->menus->isEnabled($storeId) || !$this->policy->allows($storeId)
        ) {
            return null;
        }
        $menu = $this->written->writtenMenuOf($id, $storeId);
        $head = $menu?->getHead();

        return $head?->getMenuId() === $id && $head->getStoreId() === $storeId
            && $head->getBarHash() === $data['bar']
            && ($data['panel'] === null || $head->getSubmenusHash() === $data['panel']) ? $menu : null;
    }
}
