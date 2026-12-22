<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Check;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Store\Model\App\Emulation;

/**
 * Does something as the storefront of a store view does it, whatever area asks: in its design, its language and the
 * storefront's area
 */
class StorefrontSetting
{
    /**
     * @param Emulation $emulation
     * @param State $state
     */
    public function __construct(
        private readonly Emulation $emulation,
        private readonly State $state
    ) {
    }

    /**
     * Do it, then put the asking area's own setting back
     *
     * @param int $storeId
     * @param \Closure():void $work
     * @return void
     * @throws \Exception When the work throws
     */
    public function within(int $storeId, \Closure $work): void
    {
        $this->emulation->startEnvironmentEmulation($storeId, Area::AREA_FRONTEND, true);
        try {
            $this->state->emulateAreaCode(Area::AREA_FRONTEND, $work);
        } finally {
            $this->emulation->stopEnvironmentEmulation();
        }
    }
}
