<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Api;

/**
 * A destination for consented menu navigations beside the local totals, told only of what the store counts.
 *
 * @api
 */
interface ClickPublisherInterface
{
    /**
     * Report a link of the confirmed written version.
     *
     * @param int $storeId
     * @param string $title
     * @param string $place
     * @param int $version
     * @return void
     */
    public function publish(int $storeId, string $title, string $place, int $version): void;
}
