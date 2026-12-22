<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Click\ClickReportInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\OpeningReportInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuLookupInterface;
use Hryvinskyi\MegaMenuFrontend\Block\Menu;
use Hryvinskyi\MegaMenuFrontend\Block\Submenus;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewRender;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\DraftedMenus;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PrintedNav;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Laminas\Http\Headers;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
#[Config('hryvinskyi_mega_menu/clicks/enabled', '1')]
#[Config('hryvinskyi_mega_menu/clicks/consent', '0')]
#[Config('hryvinskyi_mega_menu/clicks/data_layer', '0')]
class ClickCaptureTest extends AbstractController
{
    use DraftedMenus;

    public function testTheLiveBarNamesItsDestinationButTheSameMenuInPreviewHasNoCollector(): void
    {
        $menu = Menus::inHeader('Live bar', [Menus::item('sale', 'Sale', Menus::toAddress('/sale'))]);
        $live = $this->bar();
        $written = Menus::get(WrittenMenuLookupInterface::class)->writtenMenuOf($menu->getId(), Menus::STORE_VIEW);
        self::assertNotNull($written);
        $preview = Menus::get(PreviewRender::class)->fragmentOf($written, null, Menus::STORE_VIEW);

        self::assertSame('sale', $live->one('./ul/li/a')->getAttribute('data-mm-link'));
        self::assertTrue($live->nav()->hasAttribute('data-mm-click'));
        self::assertFalse(PrintedNav::of($preview['nav'])->nav()->hasAttribute('data-mm-click'));
    }

    public function testAnUnchangedBarWithAFreshLazyPanelCountsItsLinkAndItsOpeningsThroughItsOwnAddress(): void
    {
        $top = Menus::item('Gear', 'Gear', Menus::toAddress('/gear'));
        $menu = Menus::inHeader('Lazy clicks', [
            Menus::dropdown($top, [Menus::item('old', 'Old', Menus::toAddress('/old'))]),
        ], ['submenus' => 'needed', 'trigger' => 'click']);
        $bar = $this->bar();
        $submenus = $bar->config()['submenus'] ?? null;
        self::assertIsArray($submenus);
        self::assertIsString($submenus['url'] ?? null);
        $this->draftOf($menu, [
            Menus::dropdown($top, [Menus::item('new', 'New', Menus::toAddress('/new'))]),
        ]);
        Menus::get(PublishingInterface::class)->publish($menu->getId(), 'admin');
        Menus::newRequest();
        $request = $this->getRequest();
        self::assertInstanceOf(Http::class, $request);
        parse_str((string)parse_url($submenus['url'], PHP_URL_QUERY), $params);
        $request->setParams($params);
        $block = Menus::get(LayoutInterface::class)->createBlock(Submenus::class);
        self::assertInstanceOf(Submenus::class, $block);
        $panel = PrintedNav::of('<nav>' . $block->toHtml() . '</nav>');
        self::assertSame('new', $panel->one('.//li/a')->getAttribute('data-mm-link'));
        self::assertSame('Gear', $panel->one('.//div/a')->getAttribute('data-mm-link'));
        self::assertFalse($bar->has('.//button[@data-mm-link]'));
        $config = json_decode($bar->nav()->getAttribute('data-mm-click'), true);
        self::assertIsArray($config);
        self::assertIsString($config['url'] ?? null);

        $page = [
            'menu' => $config['menu'], 'store' => $config['store'], 'bar' => $config['bar'],
            'panel' => $panel->one('.//*[@data-mm-panel-hash]')->getAttribute('data-mm-panel-hash'), 'phone' => true,
        ];
        $top = $bar->one('./ul/li')->getAttribute('data-mm-key');
        $this->send($request, $config['url'], $page + [
            'top' => $top, 'link' => $panel->one('.//li/a')->getAttribute('data-mm-link'),
        ]);
        $this->send($request, $config['url'], $page + ['openings' => [$top => [2, 1]]]);
        $rows = Menus::get(ClickReportInterface::class)->daily(
            $menu->getId(),
            [Menus::STORE_VIEW],
            '2020-01-01',
            '2099-12-31'
        );
        self::assertCount(1, $rows);
        self::assertSame(['Gear', 'new', true, 1], [
            $rows[0]['top'], $rows[0]['link'], $rows[0]['phone'], $rows[0]['clicks'],
        ]);
        $openings = Menus::get(OpeningReportInterface::class)->daily(
            $menu->getId(),
            [Menus::STORE_VIEW],
            '2020-01-01',
            '2099-12-31'
        );
        self::assertCount(1, $openings);
        self::assertSame(['Gear', true, 2, 1], [
            $openings[0]['top'], $openings[0]['phone'], $openings[0]['opens'], $openings[0]['followed'],
        ]);
    }

    /**
     * Post a message of the page to the address it was given, as the storefront's script does.
     *
     * @param array<string,mixed> $message
     */
    private function send(Http $request, string $url, array $message): void
    {
        $request->_resetState();
        $request->setMethod(Http::METHOD_POST);
        $headers = $request->getHeaders();
        self::assertInstanceOf(Headers::class, $headers);
        $headers->addHeaderLine('X-Requested-With', 'XMLHttpRequest');
        $headers->addHeaderLine('Content-Type', 'application/json');
        $request->setContent((string)json_encode($message));
        $this->dispatch((string)preg_replace('#^/index\.php#', '', (string)parse_url($url, PHP_URL_PATH)));
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        self::assertSame(204, $response->getHttpResponseCode());
    }

    private function bar(): PrintedNav
    {
        $block = Menus::get(LayoutInterface::class)->createBlock(Menu::class);
        self::assertInstanceOf(Menu::class, $block);

        return PrintedNav::of($block->toHtml());
    }
}
