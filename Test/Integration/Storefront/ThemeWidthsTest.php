<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Hryvinskyi\ThemeAssets\Api\AssetRendererInterface;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\View\Design\Theme\ThemeProviderInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\Theme\Model\Theme\Registration;
use PHPUnit\Framework\TestCase;

/**
 * A theme's own breakpoints reach the menu from the `etc/view.xml` of the theme and of its parent: the family of the
 * theme answers them, and the styles the platform publishes for the theme switch at them, while another theme's stay
 * as they were built
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
class ThemeWidthsTest extends TestCase
{
    private const DESIGN = __DIR__ . '/../_files/design/';
    private const CHILD = 'Hryvinskyi/mega_menu_child';
    private const PATHS = 'paths';

    /**
     * @var mixed
     */
    private mixed $components = null;

    protected function setUp(): void
    {
        $this->components = $this->registeredComponents()->getValue();
        require self::DESIGN . 'parent/registration.php';
        require self::DESIGN . 'child/registration.php';
        Menus::get(Registration::class)->register();
    }

    protected function tearDown(): void
    {
        $this->registeredComponents()->setValue(null, $this->components);
    }

    public function testAThemeHasItsOwnWidthsThenItsParentsThenTheFamilysAndItsStylesSwitchAtThem(): void
    {
        $theme = Menus::get(ThemeProviderInterface::class)->getThemeByFullPath('frontend/' . self::CHILD);

        self::assertSame(
            [
                'the family of the theme' => ['xs' => 480, 's' => 640, 'm' => 900, 'l' => 1100, 'xl' => 1440],
                'its stylesheet' => [480, 640, 900, 1100, 1440],
                'its critical style' => [480, 640, 900, 1100, 1440],
                'the stylesheet of another theme' => [480, 640, 768, 1024, 1440],
            ],
            [
                'the family of the theme' => Menus::get(ThemeFamiliesInterface::class)->ofTheme($theme)
                    ?->getBreakpoints(),
                'its stylesheet' => $this->switches('menu', self::CHILD),
                'its critical style' => $this->switches('critical-m', self::CHILD),
                'the stylesheet of another theme' => $this->switches('menu', 'Magento/luma'),
            ]
        );
    }

    /**
     * The widths from which the media conditions of a style of the menu hold, as it is published for a theme
     *
     * @param string $style
     * @param string $theme
     * @return list<int>
     */
    private function switches(string $style, string $theme): array
    {
        $css = Menus::get(AssetRendererInterface::class)->getContent(
            'Hryvinskyi_MegaMenuFrontend::css/standard/' . $style . '.css',
            ['area' => 'frontend', 'theme' => $theme]
        );
        preg_match_all('/\(min-width:(\d+)px\)/', $css, $found);
        $widths = array_map(intval(...), array_values(array_unique($found[1])));
        sort($widths);

        return $widths;
    }

    private function registeredComponents(): \ReflectionProperty
    {
        return new \ReflectionProperty(ComponentRegistrar::class, self::PATHS);
    }
}
