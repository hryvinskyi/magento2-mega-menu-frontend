<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuScriptInterface;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PrintedNav;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;
use Symfony\Component\CssSelector\CssSelectorConverter;

/**
 * A page of a store view whose theme is built on the platform's own front-end library starts the header's menu the
 * way that library starts scripts: one init block names the adapter's script for the menu's `nav`, and the menu
 * prints no button of its own, since the theme brings its own button and drawer
 */
#[AppArea('frontend'), DbIsolation(true)]
class ScriptStartTest extends AbstractController
{
    private const ADAPTER_SCRIPT = 'Hryvinskyi_MegaMenuFrontend/js/adapter/requirejs';

    public function testTheHomePageStartsTheHeadersMenuThroughOneInitBlockAndPrintsNoButtonOfTheMenusOwn(): void
    {
        $code = Menus::inHeader('Started menu', [Menus::item('i_sale', 'Sale')])->getCode();

        $page = $this->homePage();
        $navs = $this->paths($this->elements($page, '//nav[@data-mm="' . $code . '"]'));
        $starts = $this->startsOfTheAdapter($page);

        self::assertSame(
            [
                'the menu' => 1,
                'init blocks that start the adapter' => 1,
                'the elements they start it on' => $navs,
                "buttons of the menu's own" => 0,
                'the plain opener, for a browser with no script and for no other' => [1, 0],
            ],
            [
                'the menu' => count($navs),
                'init blocks that start the adapter' => count($starts),
                'the elements they start it on' => $this->paths(array_merge(
                    ...array_map(fn (string $selector): array => $this->selected($page, $selector), $starts)
                )),
                "buttons of the menu's own" => count(
                    $this->elements($page, '//*[' . PrintedNav::hasClass('mm__burger') . ']')
                ),
                'the plain opener, for a browser with no script and for no other' => $this->plainOpeners($page),
            ]
        );
    }

    /**
     * Where elements stand in the page
     *
     * @param list<\DOMElement> $elements
     * @return list<string>
     */
    private function paths(array $elements): array
    {
        return array_map(static fn (\DOMElement $element): string => (string)$element->getNodePath(), $elements);
    }

    #[Config(MenuScriptInterface::XML_PATH_ADAPTER, 'none', 'store', 'default')]
    public function testWithTheAdapterNoneTheHomePageHoldsTheMenuAndNoInitBlockThatStartsIt(): void
    {
        $code = Menus::inHeader('Unstarted menu', [Menus::item('i_sale', 'Sale')])->getCode();

        $page = $this->homePage();

        self::assertSame(
            [
                'the menu' => 1,
                'init blocks that start the adapter' => 0,
                'the plain opener, for a browser with no script and for every other' => [0, 1],
            ],
            [
                'the menu' => count($this->elements($page, '//nav[@data-mm="' . $code . '"]')),
                'init blocks that start the adapter' => count($this->startsOfTheAdapter($page)),
                'the plain opener, for a browser with no script and for every other' => $this->plainOpeners($page),
            ]
        );
    }

    /**
     * How many plain openers of a menu the page holds where only a browser with no script sees them, and elsewhere
     *
     * @param \DOMXPath $page
     * @return array{int, int}
     */
    private function plainOpeners(\DOMXPath $page): array
    {
        $opener = '//nav//details[' . PrintedNav::hasClass('mm__open') . ']';

        return [
            count($this->elements($page, $opener . '[ancestor::noscript]')),
            count($this->elements($page, $opener . '[not(ancestor::noscript)]')),
        ];
    }

    /**
     * The home page as the application answers it, parsed
     *
     * @return \DOMXPath
     */
    private function homePage(): \DOMXPath
    {
        $this->dispatch('/');
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        $document = new \DOMDocument();
        $document->loadHTML((string)$response->getBody(), LIBXML_NOERROR | LIBXML_NOWARNING);

        return new \DOMXPath($document);
    }

    /**
     * The selectors of the page's init blocks that start the adapter's script, one per block and selector
     *
     * @param \DOMXPath $page
     * @return list<string>
     */
    private function startsOfTheAdapter(\DOMXPath $page): array
    {
        $selectors = [];
        foreach ($this->elements($page, '//script[@type="text/x-magento-init"]') as $script) {
            $components = json_decode($script->textContent, true);
            foreach (is_array($components) ? $components : [] as $selector => $started) {
                if (is_array($started) && array_key_exists(self::ADAPTER_SCRIPT, $started)) {
                    $selectors[] = (string)$selector;
                }
            }
        }

        return $selectors;
    }

    /**
     * The elements of the page a CSS selector finds, as the library finds them
     *
     * @param \DOMXPath $page
     * @param string $selector
     * @return list<\DOMElement>
     */
    private function selected(\DOMXPath $page, string $selector): array
    {
        return $this->elements($page, (new CssSelectorConverter())->toXPath($selector));
    }

    /**
     * The elements of the page an XPath expression finds
     *
     * @param \DOMXPath $page
     * @param string $expression
     * @return list<\DOMElement>
     */
    private function elements(\DOMXPath $page, string $expression): array
    {
        $found = $page->query($expression);
        $elements = [];
        foreach ($found === false ? [] : $found as $node) {
            if ($node instanceof \DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }
}
