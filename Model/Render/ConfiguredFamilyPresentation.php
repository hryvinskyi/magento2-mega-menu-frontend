<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuFrontend\Api\FamilyPresentationInterface;

/**
 * What a theme family brings for the menu, configured by a virtual type's arguments
 *
 * Whether the family's themes bring their own button and drawer, and the asset ids of the family's styles, are
 * arguments; a family configured without styles prints none.
 */
class ConfiguredFamilyPresentation implements FamilyPresentationInterface
{
    private const BAR_FROM = '{bar}';

    /**
     * @param bool $ownsDrawer Whether the family's themes have their own button and drawer that hold the menu
     * @param string $criticalStyle The asset id of the critical style, with `{bar}` where the name of the breakpoint
     *                              the bar starts at goes; '' for none
     * @param string $stylesheet The asset id of the full stylesheet; '' for none
     */
    public function __construct(
        private readonly bool $ownsDrawer,
        private readonly string $criticalStyle = '',
        private readonly string $stylesheet = ''
    ) {
    }

    /**
     * @inheritDoc
     */
    public function ownsDrawer(): bool
    {
        return $this->ownsDrawer;
    }

    /**
     * @inheritDoc
     */
    public function getCriticalStyle(string $barFrom): string
    {
        return str_replace(self::BAR_FROM, $barFrom, $this->criticalStyle);
    }

    /**
     * @inheritDoc
     */
    public function getStylesheet(): string
    {
        return $this->stylesheet;
    }
}
