<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Hryvinskyi\MegaMenuFrontend\Api\FamilyPresentationInterface;
use Hryvinskyi\ThemeAssets\Api\AssetRendererInterface;

/**
 * The menu's two styles as tags, from the store view's theme family
 *
 * The style sheets scope every rule that differs between a bar and a drawer by a class of the menu's `nav` that
 * names the breakpoint its bar starts at (`mm--bar-<name>`), so menus whose bars start at different breakpoints
 * share one stylesheet on one page. The critical style, for that breakpoint, is printed inline, so the first paint
 * needs no request and the style travels with the printed menu wherever that is kept. The full stylesheet is the
 * same for every menu of the family and is printed as a link, which the browser fetches once and keeps for the whole
 * shop.
 * Both go through the renderer of the shop's assets, so the page's content security policy treats them as the
 * platform's own. A family that brings no style, and a store view without a family, print neither, and the renderer
 * is never asked for a file that is not there.
 */
class MenuStyles
{
    private const BAR_FROM = 'mm--bar-';

    /**
     * @param FamilyPresentations $presentations
     * @param BarWidth $barWidth
     * @param AssetRendererInterface $renderer
     */
    public function __construct(
        private readonly FamilyPresentations $presentations,
        private readonly BarWidth $barWidth,
        private readonly AssetRendererInterface $renderer
    ) {
    }

    /**
     * Get the class of a menu's `nav` that names the breakpoint its bar starts at
     *
     * @param MenuDesignInterface $design
     * @param ThemeFamilyInterface|null $family The store view's theme family; null when it has none
     * @return string '' when no breakpoint of a family is named
     */
    public function navClass(MenuDesignInterface $design, ?ThemeFamilyInterface $family): string
    {
        $barFrom = $this->barWidth->nameOf($design, $family);

        return $barFrom === null ? '' : self::BAR_FROM . $barFrom;
    }

    /**
     * Get the critical style of a menu, inline
     *
     * @param MenuDesignInterface $design The menu's Design, which may name the breakpoint its bar starts at
     * @param ThemeFamilyInterface|null $family The store view's theme family; null when it has none
     * @return string '' when the family brings none
     */
    public function critical(MenuDesignInterface $design, ?ThemeFamilyInterface $family): string
    {
        $barFrom = $this->barWidth->nameOf($design, $family);
        $style = $barFrom === null ? '' : ($this->presentationOf($family)?->getCriticalStyle($barFrom) ?? '');

        return $this->inline($style);
    }

    /**
     * The preview can replace its navigation with a bar starting at any breakpoint of the same family.
     */
    public function previewCritical(?ThemeFamilyInterface $family): string
    {
        $presentation = $this->presentationOf($family);
        if ($family === null || $presentation === null) {
            return '';
        }
        $styles = [];
        foreach (array_keys($family->getBreakpoints()) as $name) {
            $style = $presentation->getCriticalStyle($name);
            $styles[$style] ??= $this->inline($style);
        }

        return implode('', $styles);
    }

    private function inline(string $style): string
    {
        return $style === '' ? '' : $this->renderer->renderStyle($style, AssetRendererInterface::RENDER_INLINE);
    }

    /**
     * Get the link to the family's full stylesheet
     *
     * @param ThemeFamilyInterface|null $family The store view's theme family; null when it has none
     * @return string '' when the family brings none
     */
    public function stylesheet(?ThemeFamilyInterface $family): string
    {
        $stylesheet = $this->presentationOf($family)?->getStylesheet() ?? '';

        return $stylesheet === ''
            ? ''
            : $this->renderer->renderStyle($stylesheet, AssetRendererInterface::RENDER_EXTERNAL);
    }

    /**
     * The presentation of a theme family
     *
     * @param ThemeFamilyInterface|null $family
     * @return FamilyPresentationInterface|null
     */
    private function presentationOf(?ThemeFamilyInterface $family): ?FamilyPresentationInterface
    {
        return $family === null ? null : $this->presentations->ofFamily($family->getCode());
    }
}
