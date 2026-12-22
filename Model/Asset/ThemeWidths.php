<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Asset;

use Magento\Framework\View\Asset\File\FallbackContext;
use Magento\Framework\View\Asset\PreProcessor\Chain;
use Magento\Framework\View\Asset\PreProcessorInterface;
use Magento\Framework\View\Design\Theme\ThemeProviderInterface;

/**
 * Publishes the menu's styles with the breakpoints of the theme they are published for
 *
 * One of the platform's steps between a style's source file and its published content, so it holds for the critical
 * style printed in the page, for the linked stylesheet and for a static deploy alike. A file that is no style of the
 * menu, and every style of a theme that keeps its family's widths, passes unread and unchanged.
 */
class ThemeWidths implements PreProcessorInterface
{
    private const MINIFIED = '/\.min\.css$/';

    /**
     * @param ThemeProviderInterface $themes
     * @param FamilyStyles $styles
     * @param MediaWidths $widths
     */
    public function __construct(
        private readonly ThemeProviderInterface $themes,
        private readonly FamilyStyles $styles,
        private readonly MediaWidths $widths
    ) {
    }

    /**
     * @inheritDoc
     */
    public function process(Chain $chain): void
    {
        $changed = $this->changedWidths($chain);
        if ($changed !== []) {
            $chain->setContent($this->widths->change($chain->getContent(), $changed));
        }
    }

    /**
     * The widths to change in the content of a chain
     *
     * @param Chain $chain
     * @return array<int,int>
     */
    private function changedWidths(Chain $chain): array
    {
        $asset = $chain->getAsset();
        $context = $asset->getContext();
        if (!$context instanceof FallbackContext || $asset->getModule() === '') {
            return [];
        }
        $theme = $this->themes->getThemeByFullPath($context->getAreaCode() . '/' . $context->getThemePath());
        $file = (string)preg_replace(self::MINIFIED, '.css', $asset->getFilePath());

        return $theme->getThemePath() ? $this->styles->changedWidths($asset->getModule() . '::' . $file, $theme) : [];
    }
}
