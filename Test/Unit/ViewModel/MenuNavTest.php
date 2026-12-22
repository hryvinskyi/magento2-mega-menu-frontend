<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\ViewModel;

use Hryvinskyi\MegaMenuFrontend\Api\AdapterBootstrapInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\ClickConfig;
use Hryvinskyi\MegaMenuFrontend\Model\Render\ElementIds;
use Hryvinskyi\MegaMenuFrontend\Model\Render\FamilyPresentations;
use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuStyles;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Partials;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PrintedMenu;
use Hryvinskyi\MegaMenuFrontend\Model\Render\RootAttributes;
use Hryvinskyi\MegaMenuFrontend\Model\Render\ScriptConfig;
use Hryvinskyi\MegaMenuFrontend\Model\Render\ScriptInit;
use Hryvinskyi\MegaMenuFrontend\ViewModel\MenuBottomBarFactory;
use Hryvinskyi\MegaMenuFrontend\ViewModel\MenuNav;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The control that opens the menu on a phone with no script: always there when nothing starts the menu's script, kept
 * for a browser that runs none when something does, and left out of a draft's render, whose screen runs its script
 */
class MenuNavTest extends TestCase
{
    /**
     * @return array<string, array{string, bool, string}>
     */
    public static function starts(): array
    {
        return [
            'nothing starts the menu' => ['', false, MenuNav::OPENER_ALWAYS],
            'a script starts the menu' => ['Vendor_Module::start.phtml', false, MenuNav::OPENER_WITHOUT_SCRIPT],
            'a script starts the render of a draft' => ['Vendor_Module::start.phtml', true, ''],
        ];
    }

    #[DataProvider('starts')]
    public function testThePlainOpenerIsPrintedForWhoeverNoScriptOpensTheMenuFor(
        string $template,
        bool $preview,
        string $expected
    ): void {
        $nav = new MenuNav(
            $this->createStub(MenuStyles::class),
            $this->createStub(ScriptConfig::class),
            $this->createStub(ScriptInit::class),
            $this->createStub(RootAttributes::class),
            $this->createStub(FamilyPresentations::class),
            new ElementIds(),
            $this->createStub(Partials::class),
            $this->createStub(MenuBottomBarFactory::class),
            $this->createStub(ClickConfig::class),
            $this->createConfiguredStub(PrintedMenu::class, [
                'bootstrap' => $this->createConfiguredStub(
                    AdapterBootstrapInterface::class,
                    ['getTemplate' => $template]
                ),
            ]),
            $preview
        );

        self::assertSame($expected, $nav->getPlainOpener());
    }
}
