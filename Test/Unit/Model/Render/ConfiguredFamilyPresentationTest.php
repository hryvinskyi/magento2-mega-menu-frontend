<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuFrontend\Api\FamilyPresentationInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\ConfiguredFamilyPresentation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A theme family's styles, as its wiring names them: one critical style per breakpoint a bar may start at, and one
 * stylesheet for every menu of the family
 */
class ConfiguredFamilyPresentationTest extends TestCase
{
    private const BAR_FROM = 'wide';

    /**
     * @return array<string, array{FamilyPresentationInterface, string, string}>
     */
    public static function presentations(): array
    {
        return [
            'an asset id that leaves the breakpoint open' => [
                new ConfiguredFamilyPresentation(
                    true,
                    'Vendor_Module::css/critical-{bar}.css',
                    'Vendor_Module::css/menu.css'
                ),
                'Vendor_Module::css/critical-wide.css',
                'Vendor_Module::css/menu.css',
            ],
            'an asset id of one file for every breakpoint' => [
                new ConfiguredFamilyPresentation(
                    true,
                    'Vendor_Module::css/critical.css',
                    'Vendor_Module::css/menu.css'
                ),
                'Vendor_Module::css/critical.css',
                'Vendor_Module::css/menu.css',
            ],
            'a family whose wiring names no style' => [new ConfiguredFamilyPresentation(true), '', ''],
        ];
    }

    #[DataProvider('presentations')]
    public function testTheCriticalStyleNamesTheBreakpointTheBarStartsAtAndTheStylesheetIsTheOneNamed(
        FamilyPresentationInterface $presentation,
        string $critical,
        string $stylesheet
    ): void {
        self::assertSame(
            ['the critical style' => $critical, 'the stylesheet' => $stylesheet],
            [
                'the critical style' => $presentation->getCriticalStyle(self::BAR_FROM),
                'the stylesheet' => $presentation->getStylesheet(),
            ]
        );
    }
}
