<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuLoadingInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuScriptInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VariantInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ScriptAdapterInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ScriptAdaptersInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Hryvinskyi\MegaMenuFrontend\Api\BlockRendererInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\BlockRenderers;
use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuCacheKey;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PictureLoading;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PrintedCmsBlocks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The key a cached copy of the menu is kept under: everything that changes the markup, and nothing that does not,
 * so visits shown the same menu share one copy and no visit is served another's
 */
class MenuCacheKeyTest extends TestCase
{
    /**
     * Each value the key holds, changed alone, gives another key
     *
     * @return array<string, array{callable(KeyScenario): void}>
     */
    public static function whatTheKeyHolds(): array
    {
        return [
            'another menu' => [static function (KeyScenario $s): void {
                $s->menuId = 8;
            }],
            'another store view' => [static function (KeyScenario $s): void {
                $s->storeId = 2;
            }],
            'another revision of the menu' => [static function (KeyScenario $s): void {
                $s->revision = 'b2c3d4e5f6a1';
            }],
            'another variant' => [static function (KeyScenario $s): void {
                $s->variant = '0123456789abcdef';
            }],
            'another theme' => [static function (KeyScenario $s): void {
                $s->theme = 'Vendor/other';
            }],
            'submenus asked for apart from the page' => [static function (KeyScenario $s): void {
                $s->submenusApart = true;
            }],
            'pictures loaded with the page' => [static function (KeyScenario $s): void {
                $s->pictures = 'page';
            }],
            'another script adapter' => [static function (KeyScenario $s): void {
                $s->adapter = 'other';
            }],
            'another hover delay' => [static function (KeyScenario $s): void {
                $s->hoverDelay = 300;
            }],
            'a bar that starts at another breakpoint' => [static function (KeyScenario $s): void {
                $s->barFrom = 'l';
            }],
            'another print of the menu on the page, whose ids carry a suffix' => [
                static function (KeyScenario $s): void {
                    $s->idSuffix = '--footer';
                },
            ],
            'another vary string, when a kind of block of the menu varies by customer' => [
                static function (KeyScenario $s): void {
                    $s->blockKinds = ['products'];
                    $s->renderers = ['products' => true];
                    $s->varyString = 'another-visitor';
                },
            ],
        ];
    }

    /**
     * @param callable(KeyScenario): void $change
     */
    #[DataProvider('whatTheKeyHolds')]
    public function testAChangeOfWhatTheMenuPrintsGivesAnotherKey(callable $change): void
    {
        $base = new KeyScenario();
        $changed = new KeyScenario();
        $change($changed);

        self::assertNotSame($this->keyOf($base), $this->keyOf($changed));
    }

    public function testTwoVisitorsShownOneVariantShareAKeyWhenNoKindOfBlockOfTheMenuVariesByCustomer(): void
    {
        $guest = new KeyScenario();
        $guest->blockKinds = ['links'];
        $guest->renderers = ['links' => false, 'products' => true];
        $customer = clone $guest;
        $customer->varyString = 'a-customer-of-another-group';

        self::assertSame($this->keyOf($guest), $this->keyOf($customer));
    }

    public function testWithTheSubmenusAskedForApartTwoVisitorsShownOneVariantHaveCopiesOfTheirOwn(): void
    {
        $guest = new KeyScenario();
        $guest->submenusApart = true;
        $guest->blockKinds = ['links'];
        $guest->renderers = ['links' => false];
        $customer = clone $guest;
        $customer->varyString = 'a-customer-of-another-group';

        self::assertNotSame($this->keyOf($guest), $this->keyOf($customer));
    }

    public function testACopyPrintedInsideACmsBlockIsKeptApartFromTheMenusOtherCopies(): void
    {
        $printed = new PrintedCmsBlocks();
        $menu = new KeyScenario();
        $before = $this->keyOf($menu, $printed);
        $inside = null;

        $printed->once('help', 1, function () use ($menu, $printed, &$inside): string {
            $inside = $this->keyOf($menu, $printed);

            return '';
        });

        self::assertNotSame($before, $inside);
        self::assertSame($before, $this->keyOf($menu, $printed));
    }

    /**
     * @return list<string>
     */
    private function keyOf(KeyScenario $s, PrintedCmsBlocks $printed = new PrintedCmsBlocks()): array
    {
        $key = new MenuCacheKey(
            $this->script($s),
            $this->adapters($s),
            $this->families($s),
            new BlockRenderers($this->renderers($s)),
            new PictureLoading($this->loading($s)),
            $printed
        );

        return $key->of(
            $this->head($s),
            $this->variant($s),
            $s->theme,
            $s->varyString,
            $s->idSuffix,
            $s->submenusApart
        );
    }

    private function head(KeyScenario $s): WrittenHeadInterface
    {
        return $this->createConfiguredStub(WrittenHeadInterface::class, [
            'getMenuId' => $s->menuId,
            'getStoreId' => $s->storeId,
            'getCode' => 'main-menu',
            'getRevision' => $s->revision,
            'getBlockKinds' => $s->blockKinds,
            'getPictures' => '',
        ]);
    }

    private function variant(KeyScenario $s): VariantInterface
    {
        return $this->createConfiguredStub(VariantInterface::class, ['getKey' => $s->variant]);
    }

    private function script(KeyScenario $s): MenuScriptInterface
    {
        $config = $this->createStub(MenuScriptInterface::class);
        $config->method('getHoverDelay')->willReturnCallback(
            static fn (int $storeId): int => $storeId === $s->storeId ? $s->hoverDelay : 150
        );

        return $config;
    }

    private function loading(KeyScenario $s): MenuLoadingInterface
    {
        $config = $this->createStub(MenuLoadingInterface::class);
        $config->method('getPictures')->willReturnCallback(
            static fn (int $storeId): string => $storeId === $s->storeId ? $s->pictures : 'open'
        );

        return $config;
    }

    private function adapters(KeyScenario $s): ScriptAdaptersInterface
    {
        $adapter = $this->createConfiguredStub(ScriptAdapterInterface::class, ['getCode' => $s->adapter]);
        $adapters = $this->createStub(ScriptAdaptersInterface::class);
        $adapters->method('ofStore')->willReturnCallback(
            static fn (int $storeId): ?ScriptAdapterInterface => $storeId === $s->storeId ? $adapter : null
        );

        return $adapters;
    }

    private function families(KeyScenario $s): ThemeFamiliesInterface
    {
        $family = $this->createConfiguredStub(ThemeFamilyInterface::class, ['getBarFrom' => $s->barFrom]);
        $families = $this->createStub(ThemeFamiliesInterface::class);
        $families->method('ofStore')->willReturnCallback(
            static fn (int $storeId): ?ThemeFamilyInterface => $storeId === $s->storeId ? $family : null
        );

        return $families;
    }

    /**
     * @return array<string, BlockRendererInterface>
     */
    private function renderers(KeyScenario $s): array
    {
        $renderers = [];
        foreach ($s->renderers as $kind => $varies) {
            $renderers[$kind] = $this->createConfiguredStub(BlockRendererInterface::class, [
                'getKind' => $kind,
                'getTemplate' => 'Vendor_Module::block.phtml',
                'variesByCustomer' => $varies,
            ]);
        }

        return $renderers;
    }
}
