<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture;

use Hryvinskyi\MegaMenuFrontend\Api\FamilyPresentationInterface;

/**
 * What the trial family brings for the menu: a drawer of its own, and no style
 */
class TrialPresentation implements FamilyPresentationInterface
{
    /**
     * @inheritDoc
     */
    public function ownsDrawer(): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    public function getCriticalStyle(string $barFrom): string
    {
        return '';
    }

    /**
     * @inheritDoc
     */
    public function getStylesheet(): string
    {
        return '';
    }
}
