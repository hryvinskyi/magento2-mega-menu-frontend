<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Asset;

use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\FamilyPresentations;
use Magento\Framework\View\Design\ThemeInterface;

/**
 * Which widths a style of the menu was built with, and which the theme it is published for has in their place
 *
 * The styles of a family are built once, for the widths the family was registered with. A theme of the family may
 * state widths of its own, and then its copy of each style switches at those.
 */
class FamilyStyles
{
    /**
     * @param ThemeFamiliesInterface $families
     * @param FamilyPresentations $presentations
     */
    public function __construct(
        private readonly ThemeFamiliesInterface $families,
        private readonly FamilyPresentations $presentations
    ) {
    }

    /**
     * Get the widths a file switches at in a theme otherwise than it was built
     *
     * @param string $assetId The file's asset id, such as `Vendor_Module::css/menu.css`
     * @param ThemeInterface $theme The theme the file is published for
     * @return array<int,int> Width as built → width in the theme, both in pixels; empty when the file is no style of
     *     the theme's menu and when the theme keeps the family's widths
     */
    public function changedWidths(string $assetId, ThemeInterface $theme): array
    {
        $family = $this->families->ofTheme($theme);
        if ($family === null || !$this->isStyleOf($family, $assetId)) {
            return [];
        }
        $changed = [];
        $widths = $family->getBreakpoints();
        foreach ($this->builtFor($family->getCode()) as $name => $built) {
            if (isset($widths[$name]) && $widths[$name] !== $built) {
                $changed[$built] = $widths[$name];
            }
        }

        return $changed;
    }

    /**
     * Whether a file is the stylesheet of a family or its critical style for one of its breakpoints
     *
     * @param ThemeFamilyInterface $family
     * @param string $assetId
     * @return bool
     */
    private function isStyleOf(ThemeFamilyInterface $family, string $assetId): bool
    {
        $presentation = $this->presentations->ofFamily($family->getCode());
        if ($presentation === null) {
            return false;
        }
        if ($presentation->getStylesheet() === $assetId) {
            return true;
        }
        foreach (array_keys($family->getBreakpoints()) as $name) {
            if ($presentation->getCriticalStyle($name) === $assetId) {
                return true;
            }
        }

        return false;
    }

    /**
     * The breakpoints a family was registered with, which its styles are built for
     *
     * @param string $code The family's code
     * @return array<string,int>
     */
    private function builtFor(string $code): array
    {
        foreach ($this->families->all() as $registered) {
            if ($registered->getCode() === $code) {
                return $registered->getBreakpoints();
            }
        }

        return [];
    }
}
