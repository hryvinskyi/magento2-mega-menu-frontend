<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\AskedAddresses;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\LinkedStylesheet;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Laminas\Http\Header\HeaderInterface;
use Magento\Framework\App\PageCache\Identifier as PageIdentifier;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\PageCache\Model\Cache\Type as FullPageCache;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;
use PHPUnit\Framework\Attributes\Depends;

/**
 * The header's menu under the page cache: under a page cache that includes fragments the menu that is the same on
 * every page is a fragment of its own, so a page carries no tag of it and a publish rebuilds the fragment and no
 * page; a menu with a rule about the page, and any menu under the built-in page cache, is written into the page
 *
 * The page cache's observer remembers which page cache is in use for the life of its object, so each test runs in
 * an application of its own. No page cache server runs here: the include is answered by the platform's own
 * controller, as the server would ask it.
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true), Cache('full_page', true)]
class PageCacheTest extends AbstractController
{
    use AskedAddresses;

    private const PAGE_CACHE = 'system/full_page_cache/caching_application';
    private const BUILT_IN = 1;
    private const VARNISH = 2;
    private const BLOCK = 'hryvinskyi.mega_menu.header';
    private const BOTTOM_BAR = 'hryvinskyi.mega_menu.bottom_bar';
    private const FOOT = '<div class="mm mm__foot">';

    #[Config(self::PAGE_CACHE, self::VARNISH)]
    public function testUnderVarnishTheHeaderMenuWithoutARuleAboutThePageIsAFragmentAndThePageCarriesNoTagOfIt(): string
    {
        $menu = Menus::inHeader('Fragment menu', [Menus::item('i_sale', 'Sale')], ['bottomBar' => true]);

        $this->dispatchUncached('/');

        $include = $this->includeOfTheMenu();
        $tags = $this->tags();
        self::assertSame(
            [
                'an include in the menu\'s place' => true,
                'an include in the place of its bottom bar' => true,
                'the menu in the page' => false,
                'the foot of its drawer in the page, which varies by who is signed in' => true,
                'the header tag' => true,
                'the bar tag' => false,
                'the submenus tag' => false,
            ],
            [
                'an include in the menu\'s place' => $include !== null,
                'an include in the place of its bottom bar' => $this->includeOf(self::BOTTOM_BAR) !== null,
                'the menu in the page' => str_contains($this->body(), 'data-mm="' . $menu->getCode() . '"'),
                'the foot of its drawer in the page, which varies by who is signed in' => str_contains(
                    $this->body(),
                    self::FOOT
                ),
                'the header tag' => in_array(Menus::tags()->ofHeader(Menus::STORE_VIEW), $tags, true),
                'the bar tag' => in_array(Menus::tags()->ofMenu($menu->getId()), $tags, true),
                'the submenus tag' => in_array(Menus::tags()->ofSubmenus($menu->getId()), $tags, true),
            ]
        );

        return (string)$include;
    }

    #[Depends('testUnderVarnishTheHeaderMenuWithoutARuleAboutThePageIsAFragmentAndThePageCarriesNoTagOfIt')]
    #[Config(self::PAGE_CACHE, self::VARNISH)]
    public function testTheAddressOfTheIncludeAnswersWithTheMenuAndItsTags(string $include): void
    {
        $menu = Menus::inHeader('Fragment menu', [Menus::item('i_sale', 'Sale')]);

        $this->dispatchUncached($include);

        $tags = $this->tags();
        self::assertSame(
            ['the menu' => true, 'the bar tag' => true, 'the submenus tag' => true],
            [
                'the menu' => str_contains($this->body(), 'data-mm="' . $menu->getCode() . '"'),
                'the bar tag' => in_array(Menus::tags()->ofMenu($menu->getId()), $tags, true),
                'the submenus tag' => in_array(Menus::tags()->ofSubmenus($menu->getId()), $tags, true),
            ]
        );
    }

    #[Config(self::PAGE_CACHE, self::VARNISH)]
    public function testUnderVarnishAHeaderMenuWithARuleAboutThePageIsWrittenIntoThePageWithItsTags(): void
    {
        $menu = Menus::inHeader('Page rule menu', [
            Menus::item('i_home', 'Mm home page only', null, Menus::rule('page_type', '==', 'home')),
        ]);

        $this->dispatchUncached('/');

        $this->assertTheMenuIsInThePageWithItsTags($menu, 'Mm home page only');
    }

    #[Config(self::PAGE_CACHE, self::BUILT_IN)]
    public function testUnderTheBuiltInPageCacheTheMenuIsWrittenIntoThePageWithItsTagsAlthoughItHasALifetime(): void
    {
        $menu = Menus::inHeader('Built-in menu', [Menus::item('i_sale', 'Mm built-in sale')]);

        $this->dispatchUncached('/');

        $this->assertTheMenuIsInThePageWithItsTags($menu, 'Mm built-in sale');
    }

    #[Config(self::PAGE_CACHE, self::BUILT_IN)]
    public function testTheCopyOfAMenusStylesheetThePageCacheAnswersAHitWithIsTheStylesheetItself(): string
    {
        $menu = Menus::inHeader('Cached styles', [
            Menus::with(Menus::item('i_sale', 'Mm cached sale'), ['ds' => ['bg' => '#a13a1c']]),
        ]);

        $address = LinkedStylesheet::addressFor($menu);

        $identifier = $this->askUncached($address);

        $kept = Menus::get(FullPageCache::class)->load($identifier);
        $copy = is_string($kept) ? Menus::get(SerializerInterface::class)->unserialize($kept) : null;
        self::assertSame(
            [
                'the stylesheet answered' => true,
                'the status of the copy' => 200,
                'the body of the copy' => $this->answerBody(),
                'what the copy is' => 'text/css; charset=utf-8',
            ],
            [
                'the stylesheet answered' => str_contains($this->answerBody(), '[data-mm-part="i_sale"]'),
                'the status of the copy' => is_array($copy) ? ($copy['status_code'] ?? null) : null,
                'the body of the copy' => is_array($copy) ? ($copy['content'] ?? null) : null,
                'what the copy is' => is_array($copy) && is_array($copy['headers'] ?? null)
                    ? ($copy['headers']['Content-Type'] ?? null)
                    : null,
            ]
        );

        return $address;
    }

    /**
     * The menu was rolled back with the test before, so nothing but the page cache can answer its address
     */
    #[Depends('testTheCopyOfAMenusStylesheetThePageCacheAnswersAHitWithIsTheStylesheetItself')]
    #[Config(self::PAGE_CACHE, self::BUILT_IN)]
    public function testAMenusStylesheetAnsweredByThePageCacheIsKeptByABrowserForGoodToo(string $address): void
    {
        $answer = $this->askAgain($address);
        $stylesheet = $answer->getContent();
        self::assertIsString($stylesheet);

        self::assertSame(
            ['the stylesheet' => true, 'kept by a browser' => 'immutable, max-age=31536000, public'],
            [
                'the stylesheet' => str_contains($stylesheet, '[data-mm-part="i_sale"]'),
                'kept by a browser' => $this->headerOf($answer, 'Cache-Control'),
            ]
        );
    }

    private function assertTheMenuIsInThePageWithItsTags(MenuInterface $menu, string $title): void
    {
        $tags = $this->tags();
        self::assertSame(
            [
                'the menu in the page' => true,
                'its item' => true,
                'an include in its place' => false,
                'the bar tag' => true,
                'the submenus tag' => true,
            ],
            [
                'the menu in the page' => str_contains($this->body(), 'data-mm="' . $menu->getCode() . '"'),
                'its item' => str_contains($this->body(), $title),
                'an include in its place' => $this->includeOfTheMenu() !== null,
                'the bar tag' => in_array(Menus::tags()->ofMenu($menu->getId()), $tags, true),
                'the submenus tag' => in_array(Menus::tags()->ofSubmenus($menu->getId()), $tags, true),
            ]
        );
    }

    /**
     * Ask the application for an address whose page the page cache does not hold, so that the answer is rendered
     *
     * The cached page is removed under the identifier the page cache reads it by: a page an earlier run left in the
     * test application's page cache would otherwise be answered in place of a rendering.
     */
    private function dispatchUncached(string $uri): void
    {
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setRequestUri($uri);
        Menus::get(FullPageCache::class)->remove(Menus::get(PageIdentifier::class)->getValue());
        $this->dispatch($uri);
    }

    private function includeOfTheMenu(): ?string
    {
        return $this->includeOf(self::BLOCK);
    }

    /**
     * The address of the include that stands in the place of a block, as a path the application is asked for
     */
    private function includeOf(string $block): ?string
    {
        preg_match_all('/<esi:include src="([^"]+)"/', $this->body(), $found);
        foreach ($found[1] as $source) {
            if (str_contains(urldecode($source), $block)) {
                $path = (string)parse_url(html_entity_decode($source), PHP_URL_PATH);

                return (string)preg_replace('#^/index\.php#', '', $path);
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function tags(): array
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        $header = $response->getHeader('X-Magento-Tags');

        return $header instanceof HeaderInterface ? explode(',', (string)$header->getFieldValue()) : [];
    }

    private function body(): string
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);

        return (string)$response->getBody();
    }
}
