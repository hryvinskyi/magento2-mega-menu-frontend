<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Asset;

use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Asset\FamilyStyles;
use Hryvinskyi\MegaMenuFrontend\Model\Render\ConfiguredFamilyPresentation;
use Hryvinskyi\MegaMenuFrontend\Model\Render\FamilyPresentations;
use Magento\Framework\View\Design\ThemeInterface;

/**
 * A theme of a family with three breakpoints, whose menu is styled by one stylesheet and a critical style for each
 */
trait StyledTheme
{
    /**
     * The styles of the theme's menu
     *
     * @param ThemeInterface $theme
     * @param array<string,int> $stated the widths the theme states, by breakpoint
     * @return FamilyStyles
     */
    private function stylesOf(ThemeInterface $theme, array $stated): FamilyStyles
    {
        $widths = ['m' => 768, 'l' => 1024, 'xl' => 1440];
        $registered = $this->createConfiguredStub(
            ThemeFamilyInterface::class,
            ['getCode' => 'standard', 'getBreakpoints' => $widths]
        );
        $ofTheme = $this->createConfiguredStub(
            ThemeFamilyInterface::class,
            ['getCode' => 'standard', 'getBreakpoints' => array_replace($widths, $stated)]
        );
        $families = $this->createMock(ThemeFamiliesInterface::class);
        $families->method('all')->willReturn([$registered]);
        $families->method('ofTheme')->with($theme)->willReturn($ofTheme);

        return new FamilyStyles($families, new FamilyPresentations(['standard' => new ConfiguredFamilyPresentation(
            true,
            'Vendor_Menu::css/critical-{bar}.css',
            'Vendor_Menu::css/menu.css'
        )]));
    }
}
