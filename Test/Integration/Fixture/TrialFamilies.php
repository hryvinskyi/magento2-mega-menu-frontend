<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture;

use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Magento\Framework\View\Design\ThemeInterface;

/**
 * The theme families of a test that installed the trial family: that family, for every store view
 */
class TrialFamilies implements ThemeFamiliesInterface
{
    /**
     * @param TrialFamily $family
     */
    public function __construct(
        private readonly TrialFamily $family
    ) {
    }

    /**
     * @inheritDoc
     */
    public function ofStore(int $storeId): ?ThemeFamilyInterface
    {
        return $this->family;
    }

    /**
     * @inheritDoc
     */
    public function ofTheme(ThemeInterface $theme): ?ThemeFamilyInterface
    {
        return $this->family;
    }

    /**
     * @inheritDoc
     */
    public function all(): array
    {
        return [$this->family];
    }
}
