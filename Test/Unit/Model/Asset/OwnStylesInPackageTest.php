<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Asset;

use Hryvinskyi\MegaMenuFrontend\Model\Asset\OwnStylesInPackage;
use Magento\Deploy\Package\Package;
use Magento\Deploy\Package\PackageFile;
use Magento\Deploy\Package\PackagePool;
use Magento\Framework\View\Asset\PreProcessor\FileNameResolver;
use Magento\Framework\View\Design\ThemeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A static deploy that shares files between themes gives a theme with widths of its own the menu's styles as files of
 * its own, and every other theme keeps sharing them
 */
class OwnStylesInPackageTest extends TestCase
{
    use StyledTheme;

    /**
     * @return array<string, array{array<string, int>, list<string>}>
     */
    public static function themes(): array
    {
        return [
            'a theme with a width of its own' => [['m' => 900], ['Vendor_Menu::css/menu.css']],
            'a theme that states none' => [[], []],
        ];
    }

    /**
     * @param array<string,int> $stated the widths the theme states
     * @param list<string> $deployed the files the theme's package deploys itself
     */
    #[DataProvider('themes')]
    public function testAThemeWithWidthsOfItsOwnDeploysTheMenusStylesItself(array $stated, array $deployed): void
    {
        $theme = $this->createStub(ThemeInterface::class);
        $pool = $this->createStub(PackagePool::class);
        $shared = $this->package($pool, Package::BASE_THEME);
        $own = $this->package($pool, 'Vendor/shop');
        $pool->method('getThemeModel')->willReturn($theme);
        $pool->method('getPackage')->willReturnCallback(
            static fn (string $path): ?Package => [$shared->getPath() => $shared][$path] ?? null
        );
        foreach (['css/menu.css', 'css/other.css'] as $name) {
            $file = new PackageFile($name, $name, 'frontend', null, null, 'Vendor_Menu');
            $file->setDeployedFileName($name);
            $file->setPackage($shared);
        }

        (new OwnStylesInPackage($this->stylesOf($theme, $stated)))->process($own, []);

        self::assertSame(
            ['files' => $deployed, 'map' => $deployed, 'themes' => array_fill(0, count($deployed), 'Vendor/shop')],
            [
                'files' => array_keys($own->getFiles()),
                'map' => array_keys($own->getMap()),
                'themes' => array_values(array_map(
                    static fn (PackageFile $file): string => $file->getTheme(),
                    $own->getFiles()
                )),
            ]
        );
    }

    /**
     * The storefront package of a theme for every locale
     *
     * @param PackagePool $pool
     * @param string $theme
     * @return Package
     */
    private function package(PackagePool $pool, string $theme): Package
    {
        return new Package(
            $pool,
            $this->createStub(FileNameResolver::class),
            'frontend',
            $theme,
            Package::BASE_LOCALE,
            true
        );
    }
}
