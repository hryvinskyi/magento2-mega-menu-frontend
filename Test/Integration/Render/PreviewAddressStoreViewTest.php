<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Render;

use Hryvinskyi\MegaMenuApi\Api\Preview\PreviewAddressInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Test\Fixture\Group as GroupFixture;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\Store\Test\Fixture\Website as WebsiteFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * The address a draft is previewed at, written by the screen of the admin for a store view of a website other than
 * the default one: the storefront is switched to that store view, the one the signed facts name, so the render is
 * answered rather than refused as an address of another store view
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class PreviewAddressStoreViewTest extends TestCase
{
    private const EDITOR = 'http://localhost';
    private const MENU = 7;

    #[
        DataFixtureBeforeTransaction(WebsiteFixture::class, as: 'website'),
        DataFixtureBeforeTransaction(GroupFixture::class, ['website_id' => '$website.id$'], as: 'group'),
        DataFixtureBeforeTransaction(StoreFixture::class, ['store_group_id' => '$group.id$'], as: 'store'),
    ]
    public function testTheAddressOfAStoreViewOfAnotherWebsiteSwitchesTheStorefrontToThatStoreView(): void
    {
        $store = DataFixtureStorageManager::getStorage()->get('store');
        self::assertInstanceOf(StoreInterface::class, $store);
        $storeId = (int)$store->getId();

        $addresses = Bootstrap::getObjectManager()->get(PreviewAddressInterface::class);
        self::assertInstanceOf(PreviewAddressInterface::class, $addresses);
        $address = $addresses->urlOf(self::MENU, $storeId, self::EDITOR);

        parse_str((string)parse_url($address, PHP_URL_QUERY), $query);
        self::assertSame(
            ['switched to' => $store->getCode(), 'signed for' => (string)$storeId],
            ['switched to' => $query['___store'] ?? null, 'signed for' => $query['store'] ?? null],
            $address
        );
    }
}
