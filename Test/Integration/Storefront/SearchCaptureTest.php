<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Hryvinskyi\MegaMenu\Model\Suggestion\Search\SearchTermsInterface;
use Hryvinskyi\MegaMenuFrontend\Block\SearchScript;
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

/** A search of the shop on its way from the tag of the results page to the table the suggestions read */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true)]
#[Config('hryvinskyi_mega_menu/clicks/consent', '0')]
#[Config('hryvinskyi_mega_menu/clicks/enabled', '0')]
class SearchCaptureTest extends AbstractController
{
    #[Config('hryvinskyi_mega_menu/suggestions/look', 'nightly')]
    public function testAMessageSentToTheAddressTheTagNamesIsCountedOnceForItsStoreView(): void
    {
        $said = preg_match('/ data-mm-search="([^"]*)"/', $this->tag(), $found) === 1 ? $found[1] : '';
        $config = json_decode(html_entity_decode($said, ENT_QUOTES), true);
        self::assertIsArray($config);
        self::assertSame([Menus::STORE_VIEW, []], [$config['store'] ?? null, $config['guards'] ?? null]);
        self::assertIsString($config['url'] ?? null);
        // Letters only: a search with five digits in a row reads as a number somebody has, and is not kept.
        $term = 'strap ' . strtr(bin2hex(random_bytes(4)), '0123456789', 'ghijklmnop');

        $before = $this->counted();
        $this->send($config['url'], ['store' => Menus::STORE_VIEW, 'search' => ' ' . strtoupper($term), 'from' => '']);
        $this->send($config['url'], ['store' => Menus::STORE_VIEW, 'search' => 'someone@shop.test', 'from' => '']);
        $this->send($config['url'], ['store' => Menus::STORE_VIEW + 1, 'search' => $term, 'from' => '']);

        self::assertSame($before + 1, $this->counted());
    }

    #[Config('hryvinskyi_mega_menu/suggestions/look', 'never')]
    public function testTheResultsPageHasNoScriptWhileNothingIsLookedFor(): void
    {
        self::assertSame('', $this->tag());
    }

    private function tag(): string
    {
        $block = Menus::get(LayoutInterface::class)->createBlock(SearchScript::class);
        self::assertInstanceOf(SearchScript::class, $block);

        return $block->toHtml();
    }

    /** The searches the store view counted today */
    private function counted(): int
    {
        $today = Menus::get(StoreClocksInterface::class)->forStore(Menus::STORE_VIEW)->now()->format('Y-m-d');

        return Menus::get(SearchTermsInterface::class)->totals(Menus::STORE_VIEW, $today, $today)['searches'];
    }

    /**
     * Post a message to an address, as the script does.
     *
     * @param array<string,mixed> $message
     */
    private function send(string $url, array $message): void
    {
        $request = $this->getRequest();
        self::assertInstanceOf(Http::class, $request);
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
}
