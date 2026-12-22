<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Api;

/**
 * Consent required to report a menu navigation.
 *
 * @api
 */
interface ClickConsentInterface
{
    /**
     * Public name of the browser API offering allows(category), or null when inactive.
     *
     * Shared markup must never contain a visitor's answer.
     *
     * @param int $storeId
     * @return array{api:string,category:string}|null
     */
    public function browser(int $storeId): ?array;

    /**
     * Check the visitor of the incoming request.
     *
     * @return bool
     */
    public function allows(): bool;
}
