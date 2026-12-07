<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render\Submenu;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Submenu\GridSubmenuRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A panel or a tabbed submenu on the grid carries its own class, and the full-width class when it spans the page
 */
class GridSubmenuRendererTest extends TestCase
{
    /**
     * @return array<string, array{bool, string}>
     */
    public static function widths(): array
    {
        return [
            'as wide as the page' => [true, 'mm__panel--mega mm__panel--full'],
            'as wide as its content' => [false, 'mm__panel--mega'],
        ];
    }

    #[DataProvider('widths')]
    public function testAFullWidthSubmenuCarriesTheFullWidthClass(bool $fullWidth, string $classes): void
    {
        $submenu = $this->createConfiguredStub(WrittenSubmenuInterface::class, ['isFullWidth' => $fullWidth]);

        self::assertSame(
            $classes,
            (new GridSubmenuRenderer('panel', 'Vendor_Module::panel.phtml', 'mm__panel--mega'))
                ->getPanelClasses($submenu)
        );
    }
}
