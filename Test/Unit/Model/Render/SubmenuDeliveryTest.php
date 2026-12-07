<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuLoadingInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ScriptAdapterInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ScriptAdaptersInterface;
use Hryvinskyi\MegaMenuFrontend\Api\AdapterBootstrapInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\AdapterBootstraps;
use Hryvinskyi\MegaMenuFrontend\Model\Render\SubmenuDelivery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which way a menu's submenus reach the page: the menu's own choice, else the store view's setting; with the page
 * whenever no script could ask for them, and for a menu with no submenu at all
 */
class SubmenuDeliveryTest extends TestCase
{
    private const STORE_VIEW = 3;
    private const ADAPTER = 'trial';
    private const STARTS_A_SCRIPT = 'Vendor_Module::start.phtml';

    /**
     * @return array<string, array{string, string, string|null, bool, string}> The menu's own choice, the store
     *         view's setting, the template that starts the store view's adapter (null: no bootstrap registered for
     *         it), whether the bar has a submenu, the way the submenus are delivered
     */
    public static function menus(): array
    {
        $page = MenuDesignInterface::SUBMENUS_PAGE;
        $needed = MenuDesignInterface::SUBMENUS_NEEDED;

        return [
            'the setting says with the page and the menu leaves it to the setting' =>
                ['', $page, self::STARTS_A_SCRIPT, true, $page],
            'the setting says when first needed and the menu leaves it to the setting' =>
                ['', $needed, self::STARTS_A_SCRIPT, true, $needed],
            'the menu says with the page against the setting' =>
                [$page, $needed, self::STARTS_A_SCRIPT, true, $page],
            'the menu says when first needed against the setting' =>
                [$needed, $page, self::STARTS_A_SCRIPT, true, $needed],
            'when first needed, with an adapter that starts no script' =>
                ['', $needed, '', true, $page],
            'when first needed, with an adapter that has no way of starting registered' =>
                ['', $needed, null, true, $page],
            'when first needed, for a menu without a submenu' =>
                [$needed, $needed, self::STARTS_A_SCRIPT, false, $page],
        ];
    }

    #[DataProvider('menus')]
    public function testTheSubmenusAreDeliveredTheWayTheMenuTheSettingAndTheScriptAllow(
        string $choice,
        string $setting,
        ?string $template,
        bool $hasSubmenus,
        string $delivered
    ): void {
        $config = $this->createStub(MenuLoadingInterface::class);
        $config->method('getSubmenus')->willReturnCallback(
            static fn (int $storeId): string => $storeId === self::STORE_VIEW ? $setting : ''
        );
        $adapter = $this->createConfiguredStub(ScriptAdapterInterface::class, ['getCode' => self::ADAPTER]);
        $adapters = $this->createStub(ScriptAdaptersInterface::class);
        $adapters->method('ofStore')->willReturnCallback(
            static fn (int $storeId): ?ScriptAdapterInterface => $storeId === self::STORE_VIEW ? $adapter : null
        );
        $bootstraps = $template === null ? [] : [self::ADAPTER => $this->createConfiguredStub(
            AdapterBootstrapInterface::class,
            ['getTemplate' => $template, 'getRootAttributes' => []]
        )];
        $head = $this->createConfiguredStub(WrittenHeadInterface::class, [
            'getStoreId' => self::STORE_VIEW,
            'getSubmenus' => $choice,
            'hasSubmenus' => $hasSubmenus,
        ]);

        $delivery = new SubmenuDelivery($config, new AdapterBootstraps($adapters, $bootstraps));

        self::assertSame($delivered, $delivery->of($head));
    }
}
