<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Hryvinskyi\MegaMenuFrontend\Api\FamilyPresentationInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\BarWidth;
use Hryvinskyi\MegaMenuFrontend\Model\Render\FamilyPresentations;
use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuStyles;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The menu's two styles: the critical one inline, for the breakpoint its bar starts at, and the full stylesheet as a
 * link; a store view whose theme family brings no style prints neither, and the renderer is not asked for a file
 * that does not exist
 */
class MenuStylesTest extends TestCase
{
    private const FAMILY = 'family';

    /**
     * @return array<string, array{bool, bool, string, string, string, string, string}>
     */
    public static function families(): array
    {
        return [
            'a family that brings both styles' => [
                true,
                true,
                'Vendor_Module::css/critical-{bar}.css',
                'Vendor_Module::css/menu.css',
                '[inline Vendor_Module::css/critical-wider.css]',
                '[external Vendor_Module::css/menu.css]',
                '[inline Vendor_Module::css/critical-narrow.css][inline Vendor_Module::css/critical-wide.css]'
                    . '[inline Vendor_Module::css/critical-wider.css]',
            ],
            'a family that brings no style' => [true, true, '', '', '', '', ''],
            'a family without a presentation' => [true, false, '', '', '', '', ''],
            'no family' => [false, false, '', '', '', '', ''],
        ];
    }

    #[DataProvider('families')]
    public function testTheCriticalStyleIsInlineForTheBarsBreakpointAndTheStylesheetALink(
        bool $withFamily,
        bool $withPresentation,
        string $critical,
        string $stylesheet,
        string $criticalPrinted,
        string $stylesheetPrinted,
        string $previewPrinted
    ): void {
        $renderer = new RecordingAssetRenderer();
        $presentations = $withPresentation ? [self::FAMILY => $this->presentation($critical, $stylesheet)] : [];
        $styles = new MenuStyles(new FamilyPresentations($presentations), new BarWidth(), $renderer);
        $design = $this->createConfiguredStub(MenuDesignInterface::class, ['getBarFrom' => 'wider']);
        $family = $withFamily ? $this->family() : null;

        self::assertSame(
            [
                'critical' => $criticalPrinted,
                'stylesheet' => $stylesheetPrinted,
                'asked' => $criticalPrinted === '' ? [] : ['inline', 'external'],
            ],
            [
                'critical' => $styles->critical($design, $family),
                'stylesheet' => $styles->stylesheet($family),
                'asked' => $renderer->asked(),
            ]
        );
        self::assertSame($previewPrinted, $styles->previewCritical($family));
    }

    /**
     * A family with three breakpoints, whose bar starts at the middle one
     *
     * @return ThemeFamilyInterface
     */
    private function family(): ThemeFamilyInterface
    {
        return $this->createConfiguredStub(ThemeFamilyInterface::class, [
            'getCode' => self::FAMILY,
            'getBreakpoints' => ['narrow' => 0, 'wide' => 900, 'wider' => 1200],
            'getBarFrom' => 'wide',
        ]);
    }

    /**
     * A presentation naming its styles: the critical one with `{bar}` where the breakpoint's name goes
     *
     * @param string $critical
     * @param string $stylesheet
     * @return FamilyPresentationInterface
     */
    private function presentation(string $critical, string $stylesheet): FamilyPresentationInterface
    {
        return new class ($critical, $stylesheet) implements FamilyPresentationInterface {
            public function __construct(private readonly string $critical, private readonly string $stylesheet)
            {
            }

            public function ownsDrawer(): bool
            {
                return true;
            }

            public function getCriticalStyle(string $barFrom): string
            {
                return str_replace('{bar}', $barFrom, $this->critical);
            }

            public function getStylesheet(): string
            {
                return $this->stylesheet;
            }
        };
    }
}
