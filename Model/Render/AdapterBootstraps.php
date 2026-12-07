<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Storefront\ScriptAdaptersInterface;
use Hryvinskyi\MegaMenuFrontend\Api\AdapterBootstrapInterface;

/**
 * How each script adapter is started, found by the adapter's code, and the one a store view's menu is started with
 *
 * A module adds an adapter's bootstrap with an item of the `bootstraps` argument whose name is the adapter's code.
 * A store view whose adapter is not registered, or has no bootstrap, starts nothing and asks for no attribute.
 *
 * @api
 */
class AdapterBootstraps
{
    /**
     * @param ScriptAdaptersInterface $adapters
     * @param array<string,AdapterBootstrapInterface> $bootstraps Adapter code → its bootstrap
     */
    public function __construct(
        private readonly ScriptAdaptersInterface $adapters,
        private readonly array $bootstraps = []
    ) {
    }

    /**
     * Get the bootstrap of the adapter the settings name for a store view
     *
     * @param int $storeId
     * @return AdapterBootstrapInterface|null Null when the store view's adapter is not registered or has none
     */
    public function ofStore(int $storeId): ?AdapterBootstrapInterface
    {
        $adapter = $this->adapters->ofStore($storeId);

        return $adapter === null ? null : $this->bootstraps[$adapter->getCode()] ?? null;
    }
}
