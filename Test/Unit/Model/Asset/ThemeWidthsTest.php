<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Asset;

use Hryvinskyi\MegaMenuFrontend\Model\Asset\MediaWidths;
use Hryvinskyi\MegaMenuFrontend\Model\Asset\ThemeWidths;
use Magento\Framework\View\Asset\File\FallbackContext;
use Magento\Framework\View\Asset\LocalInterface;
use Magento\Framework\View\Asset\PreProcessor\Chain;
use Magento\Framework\View\Design\Theme\ThemeProviderInterface;
use Magento\Framework\View\Design\ThemeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The menu's styles switch at the widths of the theme they are published for: a theme that states its own gets them
 * in every media condition, and any other theme gets the file as it was built, byte for byte
 */
class ThemeWidthsTest extends TestCase
{
    use StyledTheme;

    private const BUILT = '.mm{width:768px}@media (max-width:767.98px){.a{b:c}}'
        . '@media (min-width:768px) and (max-width:1023.98px){.d{e:f}}@media (min-width: 1024px){.g{h:i}}'
        . '@media (min-width:1440px){.j{k:l}}@media (prefers-reduced-motion:no-preference){.m{n:o}}';

    /**
     * @return array<string, array{string, array<string, int>, string}>
     */
    public static function styles(): array
    {
        $own = '.mm{width:768px}@media (max-width:1023.98px){.a{b:c}}'
            . '@media (min-width:1024px) and (max-width:1099.98px){.d{e:f}}@media (min-width: 1100px){.g{h:i}}'
            . '@media (min-width:1440px){.j{k:l}}@media (prefers-reduced-motion:no-preference){.m{n:o}}';

        return [
            'the stylesheet, for a theme with widths of its own' => ['css/menu.css', ['m' => 1024, 'l' => 1100], $own],
            'a critical style, published under its minified name' => [
                'css/critical-l.min.css',
                ['m' => 1024, 'l' => 1100],
                $own,
            ],
            'the stylesheet, for a theme that states none' => ['css/menu.css', [], self::BUILT],
            'a file that is no style of the menu' => ['css/other.css', ['m' => 1024, 'l' => 1100], self::BUILT],
        ];
    }

    /**
     * @param string $file
     * @param array<string,int> $stated the widths the theme states
     * @param string $published
     */
    #[DataProvider('styles')]
    public function testAStyleOfTheMenuSwitchesAtTheWidthsOfTheThemeItIsPublishedFor(
        string $file,
        array $stated,
        string $published
    ): void {
        $theme = $this->createConfiguredStub(ThemeInterface::class, ['getThemePath' => 'Vendor/shop']);
        $themes = $this->createMock(ThemeProviderInterface::class);
        $themes->method('getThemeByFullPath')->with('frontend/Vendor/shop')->willReturn($theme);
        $chain = new Chain(
            $this->createConfiguredStub(LocalInterface::class, [
                'getContext' => new FallbackContext('https://shop.example/', 'frontend', 'Vendor/shop', 'en_US'),
                'getModule' => 'Vendor_Menu',
                'getFilePath' => $file,
                'getContentType' => 'css',
            ]),
            self::BUILT,
            'css',
            $file
        );

        (new ThemeWidths($themes, $this->stylesOf($theme, $stated), new MediaWidths()))->process($chain);

        self::assertSame($published, $chain->getContent());
    }
}
