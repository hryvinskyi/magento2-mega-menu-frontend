<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Plugin;

use Hryvinskyi\MegaMenuFrontend\Model\Render\Product\PricedGroup;
use Magento\Customer\Model\Session;

/**
 * Answers the customer group a price of the menu is being printed for, where the platform asks the session for it
 */
class PriceForTheGroupPrinted
{
    /**
     * @param PricedGroup $priced
     */
    public function __construct(private readonly PricedGroup $priced)
    {
    }

    /**
     * @param Session $subject
     * @param int|string|null $result
     * @return int|string|null
     */
    public function afterGetCustomerGroupId(Session $subject, int|string|null $result): int|string|null
    {
        return $this->priced->current() ?? $result;
    }
}
