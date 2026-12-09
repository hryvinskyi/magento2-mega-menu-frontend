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
 * The render of a draft is a page of the store view: the shop's own header around it, and the draft in the place
 * that header keeps for a menu
 *
 * A mega menu is read against the header it drops out of — the logo beside it, the search and the cart above it —
 * so a menu drawn on a blank sheet tells a person nothing about what their visitors will see. The place the draft
 * takes is the one a published menu takes, which is why the render and the storefront are one mechanism with two
 * sources, and why the theme's own menu is nowhere in the render: a person previewing a draft would otherwise read
 * the published menu beside it as part of their draft.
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
     * The form the shop's header prints its search in
     */
    private const SEARCH = '//form[@id="search_mini_form"]';

    public function testTheRenderOfADraftIsAPageOfTheStoreViewWithTheDraftInTheHeadersMenuSlot(): void
    {
        $menu = Menus::inHeader('Preview as a page', [Menus::item('i_live', 'What is published')]);
        $this->draftOf($menu, [Menus::item('i_draft', 'What is drafted')]);

        $this->askUncached($this->previewOf($menu, self::EDITOR));

        $page = $this->answerPage();
        self::assertSame(
            [
                'status' => 200,
                "the shop's own logo" => 1,
                "the shop's own search" => 1,
                'the place its header keeps for a menu' => 1,
                'menus in that place' => 1,
                "the draft's own part in that place" => 1,
            ],
            [
                'status' => $this->answer()->getHttpResponseCode(),
                "the shop's own logo" => $this->howMany($page, self::LOGO),
                "the shop's own search" => $this->howMany($page, self::SEARCH),
                'the place its header keeps for a menu' => $this->howMany($page, self::MENU_SLOT),
                'menus in that place' => $this->howMany($page, self::MENU_SLOT . '//nav'),
                "the draft's own part in that place" => $this->howMany(
                    $page,
                    self::MENU_SLOT . '//nav[@data-mm]//li[@data-mm-part="i_draft"]'
                ),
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
}
