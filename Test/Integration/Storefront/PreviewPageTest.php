<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\AskedAddresses;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\DraftedMenus;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * The render of a draft is the store view's own header with the draft in the place that header keeps for a menu, and
 * nothing a visitor's page adds around it: no content, no footer, no cart, nothing printed at the end of the body —
 * while the module loader's configuration, which every script of the page needs, stays
 *
 * A mega menu is read against the header it drops out of — the logo beside it, the search above it — so a menu drawn
 * on a blank sheet tells a person nothing about what their visitors will see. Everything below the header only
 * costs the render its time and the person their view of the menu. The draft drawn is the one on the person's screen
 * when the address carries the token it was kept under, so a full load shows what is being edited and never the
 * saved draft first; a token that is no longer kept draws the saved draft and says so to the script of the render.
 *
 * Only a render through the application shows any of this: the page is built from the store view's own layout and
 * the blocks every installed module adds to it, and nothing read from a layout file would notice the header
 * missing.
 */
#[
    AppArea('frontend'),
    AppIsolation(true),
    DbIsolation(true),
    Cache('full_page', true),
    Cache('block_html', true),
]
class PreviewPageTest extends AbstractController
{
    use AskedAddresses;
    use DraftedMenus;

    /**
     * The origin of the document that shows the render
     */
    private const EDITOR = 'http://localhost';

    /**
     * The place a store view's header keeps for a menu, as the page names that place
     */
    private const MENU_SLOT = '//*[@id="store.menu"]';

    /**
     * The link the shop's header prints its logo in, as the header itself labels it
     */
    private const LOGO = '//a[@aria-label="store logo"]/img[@src]';

    /**
     * The content area of a page of the shop, as the page names that area
     */
    private const CONTENT = '//*[@id="maincontent"]';

    /**
     * The footer of a page of the shop
     */
    private const FOOTER = '//footer';

    /**
     * The cart the shop's header opens, as the cart's own markup names it
     */
    private const CART = '//*[@data-block="minicart"]';

    /**
     * The module loader's configuration, which the page links in its head
     */
    private const LOADER_CONFIG = '//head/script[contains(@src, "requirejs-config")]';

    /**
     * What the platform's catalogue prints at the end of the body of every page: the start of its browser storage
     */
    private const END_OF_BODY = 'Magento_Catalog/js/storage-manager';

    /**
     * The block of JSON data the page hands the script of the render
     */
    private const CONFIG = '//script[@type="application/json"][@data-mm-preview]';

    public function testATokenThatIsKeptDrawsTheDraftOnTheScreenInTheHeaderAndNothingBelowIt(): void
    {
        $menu = Menus::inHeader(
            'Preview with a token',
            [Menus::item('i_live', 'What is published')],
            ['bottomBar' => true]
        );
        $this->draftOf($menu, [Menus::item('i_draft', 'What is saved')]);
        $token = $this->keptDraftOf($menu, [Menus::item('i_draft', 'What is on the screen')]);

        $this->askUncached($this->previewOf($menu, self::EDITOR) . '&draft=' . $token);

        $page = $this->answerPage();
        $config = $this->configOf($page);
        self::assertSame(1, $this->howMany(
            $page,
            '//style[not(@data-mm-own) and contains(., ".mm--bar-l>.mm__bar{display:flex")]'
        ), 'Switching the bar from medium to large must keep its flex layout after the draft rules are removed.');
        self::assertSame(
            [
                'status' => 200,
                "the shop's own logo" => 1,
                'menus in the place the header keeps for one' => 1,
                'the draft on the screen, in that place' => true,
                "the draft's bottom bar" => 1,
                'the saved draft' => false,
                'a content area' => 0,
                'a footer' => 0,
                'a cart' => 0,
                'anything printed at the end of the body' => false,
                "the module loader's configuration" => 1,
                'the token told to have expired' => false,
                'the address the menu alone is fetched from' => '/mega_menu/preview/fragment/',
                'a token in that address' => false,
            ],
            [
                'status' => $this->answer()->getHttpResponseCode(),
                "the shop's own logo" => $this->howMany($page, self::LOGO),
                'menus in the place the header keeps for one' => $this->howMany($page, self::MENU_SLOT . '//nav'),
                'the draft on the screen, in that place' => str_contains(
                    $this->textOf($page, self::MENU_SLOT),
                    'What is on the screen'
                ),
                "the draft's bottom bar" => $this->howMany($page, '//nav[@data-mm-bottom]'),
                'the saved draft' => str_contains($this->answerBody(), 'What is saved'),
                'a content area' => $this->howMany($page, self::CONTENT),
                'a footer' => $this->howMany($page, self::FOOTER),
                'a cart' => $this->howMany($page, self::CART),
                'anything printed at the end of the body' => str_contains($this->answerBody(), self::END_OF_BODY),
                "the module loader's configuration" => $this->howMany($page, self::LOADER_CONFIG),
                'the token told to have expired' => $config['expired'] ?? null,
                'the address the menu alone is fetched from' => $this->pathOf($config['fragmentAddress'] ?? null),
                'a token in that address' => str_contains($this->queryOf($config['fragmentAddress'] ?? null), 'draft='),
            ]
        );
    }

    public function testATokenNoLongerKeptDrawsTheSavedDraftAndTellsTheScriptItExpired(): void
    {
        $menu = Menus::inHeader('Preview with an old token', [Menus::item('i_live', 'What is published')]);
        $this->draftOf($menu, [Menus::item('i_draft', 'What is saved')]);

        $this->askUncached($this->previewOf($menu, self::EDITOR) . '&draft=' . str_repeat('0', 64));

        $page = $this->answerPage();
        self::assertSame(
            ['status' => 200, 'the saved draft, in the header' => true, 'the token told to have expired' => true],
            [
                'status' => $this->answer()->getHttpResponseCode(),
                'the saved draft, in the header' => str_contains(
                    $this->textOf($page, self::MENU_SLOT),
                    'What is saved'
                ),
                'the token told to have expired' => $this->configOf($page)['expired'] ?? null,
            ]
        );
    }

    /**
     * The answer parsed as a browser reads it, so the test asks for elements rather than for text of the markup
     *
     * @return \DOMXPath
     */
    private function answerPage(): \DOMXPath
    {
        $document = new \DOMDocument();
        $document->loadHTML($this->answerBody(), LIBXML_NOERROR | LIBXML_NOWARNING);

        return new \DOMXPath($document);
    }

    /**
     * How many elements of the answer an XPath expression finds
     *
     * @param \DOMXPath $page
     * @param string $expression
     * @return int
     */
    private function howMany(\DOMXPath $page, string $expression): int
    {
        $found = $page->query($expression);

        return $found === false ? 0 : $found->length;
    }

    /**
     * The text of the first element an XPath expression finds
     *
     * @param \DOMXPath $page
     * @param string $expression
     * @return string '' when it finds none
     */
    private function textOf(\DOMXPath $page, string $expression): string
    {
        $found = $page->query($expression);
        $element = $found === false ? null : $found->item(0);

        return $element instanceof \DOMElement ? $element->textContent : '';
    }

    /**
     * What the page hands the script of the render
     *
     * @param \DOMXPath $page
     * @return array<mixed>
     */
    private function configOf(\DOMXPath $page): array
    {
        $config = json_decode($this->textOf($page, self::CONFIG), true);

        return is_array($config) ? $config : [];
    }

    /**
     * The path of an address, the script left out
     *
     * @param mixed $address
     * @return string
     */
    private function pathOf(mixed $address): string
    {
        return (string)preg_replace('#^(/index\.php)?#', '', (string)parse_url($this->text($address), PHP_URL_PATH));
    }

    /**
     * The query of an address
     *
     * @param mixed $address
     * @return string
     */
    private function queryOf(mixed $address): string
    {
        return (string)parse_url($this->text($address), PHP_URL_QUERY);
    }

    /**
     * A value of the config as text, '' for anything else
     *
     * @param mixed $value
     * @return string
     */
    private function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
