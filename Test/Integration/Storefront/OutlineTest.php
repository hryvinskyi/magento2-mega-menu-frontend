<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuFrontend\Block\Menu;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\AskedAddresses;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use Magento\TestFramework\TestCase\AbstractController;

#[AppArea('frontend'), AppIsolation(true), DbIsolation(true), Cache('full_page', true)]
class OutlineTest extends AbstractController
{
    use AskedAddresses;

    #[Config('hryvinskyi_mega_menu/developer/outline', '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config('dev/restrict/allow_ips', '192.0.2.1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testOnlyThePrivateStylesheetContainsTheDisplayRule(): void
    {
        $this->visit('192.0.2.1');
        self::assertStringContainsString('customer', $this->answerBody());
        self::assertStringContainsString('attr(data-mm-part)', $this->answerBody());
        self::assertStringContainsString('text/css', $this->answerHeader('Content-Type'));
    }

    #[Config('hryvinskyi_mega_menu/developer/outline', '1', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config('dev/restrict/allow_ips', '192.0.2.1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAnOrdinaryVisitGetsNoOutlinesFromTheSameLink(): void
    {
        $this->visit('192.0.2.2');
        self::assertSame('', $this->answerBody());
    }

    private function visit(string $address): void
    {
        $objects = Bootstrap::getObjectManager();
        self::assertInstanceOf(ObjectManager::class, $objects);
        $remote = $this->createStub(RemoteAddress::class);
        $remote->method('getRemoteAddress')->willReturn($address);
        $objects->addSharedInstance($remote, RemoteAddress::class, true);
        try {
            Menus::inHeader('Outline test', [
                Menus::item('i_rule', 'Guest', null, Menus::rule('customer_group', '!=', '1')),
            ]);
            $block = Menus::get(LayoutInterface::class)->createBlock(Menu::class);
            self::assertInstanceOf(Menu::class, $block);
            $html = $block->toHtml();
            self::assertStringNotContainsString('customer_group', $html);
            if (preg_match('~href="([^"]*/mega_menu/outline/[^"]*)"~', $html, $matches) !== 1) {
                self::fail('The printed menu did not link the private stylesheet.');
            }
            $key = $this->askUncached(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5));
            self::assertStringContainsString('private', $this->answerHeader('Cache-Control'));
            self::assertStringContainsString('no-store', $this->answerHeader('Cache-Control'));
            self::assertFalse($this->isCached($key));
        } finally {
            $objects->removeSharedInstance(RemoteAddress::class, true);
        }
    }
}
