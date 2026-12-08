<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenu\Test\Integration\Fixture\RecordingEventManager;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\PreviewAddressInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\VersionEditingInterface;
use Hryvinskyi\MegaMenuFrontend\Block\Preview;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\AskedAddresses;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\View\LayoutFactory;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager as TestObjectManager;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * The address a draft is previewed at, asked through the application: it shows the draft of the store view it names
 * and never the published menu, it is kept by nothing, it leaves the storefront exactly as it was, and an address
 * altered by one character is not found at all
 */
#[
    AppArea('frontend'),
    AppIsolation(true),
    DbIsolation(true),
    Cache('full_page', true),
    Cache('block_html', true),
]
class PreviewAnswerTest extends AbstractController
{
    use AskedAddresses;

    private const ACTOR = 'admin';

    /**
     * The origin of the document that shows the preview
     */
    private const EDITOR = 'http://localhost';

    /**
     * The script that tells the screen showing a render what was done in the menu, as a page links it
     */
    private const SCRIPT = '/Hryvinskyi_MegaMenuFrontend/js/preview.js';

    /**
     * The attribute that script reads the origin of that screen from
     */
    private const TELLS = 'data-mm-editor';

    /**
     * The tables the storefront reads a menu from, and the rows that decide when it is written again
     */
    private const STORED = [
        'hryvinskyi_mega_menu_written',
        'hryvinskyi_mega_menu_header',
        'hryvinskyi_mega_menu_stale',
        'hryvinskyi_mega_menu_version',
    ];

    public function testThePreviewShowsTheDraftOfTheStoreViewAndLeavesTheStorefrontAsItWas(): void
    {
        $events = $this->recordedEvents();
        $menu = Menus::inHeader('Preview menu', [Menus::item('i_live', 'What is published')]);
        $this->draftOf($menu, [Menus::panel(Menus::item('i_draft', 'What is drafted'))]);
        $address = $this->previewOf($menu);
        $stored = $this->storedState();
        $cleaned = count($events->cleanings());

        $identifier = $this->askUncached($address);

        $first = $this->answerBody();
        self::assertSame(
            [
                'status' => 200,
                'what the draft says' => true,
                'what the published menu says' => false,
                'the panel of the draft, printed with the menu' => true,
                'the address its panels would be fetched from' => false,
                'indexed by search engines' => 'noindex',
                'referrer told to the shop' => 'no-referrer',
                'the script that tells the screen what was done in the menu' => true,
                'the origin that script tells it to' => self::EDITOR,
                'kept by the page cache' => false,
                'the stored menus and the versions afterwards' => $stored,
                'tags handed to the page caches' => [],
            ],
            [
                'status' => $this->answer()->getHttpResponseCode(),
                'what the draft says' => str_contains($first, 'What is drafted'),
                'what the published menu says' => str_contains($first, 'What is published'),
                'the panel of the draft, printed with the menu' => str_contains($first, 'Inside i_draft'),
                'the address its panels would be fetched from' => str_contains($first, 'mega_menu/submenus'),
                'indexed by search engines' => $this->answerHeader('X-Robots-Tag'),
                'referrer told to the shop' => $this->answerHeader('Referrer-Policy'),
                'the script that tells the screen what was done in the menu' => str_contains($first, self::SCRIPT),
                'the origin that script tells it to' => $this->toldToTell($first),
                'kept by the page cache' => $this->isCached($identifier),
                'the stored menus and the versions afterwards' => $this->storedState(),
                'tags handed to the page caches' => array_slice($events->cleanings(), $cleaned),
            ]
        );
    }

    public function testARenderOfTheDraftIsKeptByNothingSoAChangedDraftIsShownAtOnce(): void
    {
        $menu = Menus::inHeader('Preview again', [Menus::item('i_live', 'What is published')]);
        $this->draftOf($menu, [Menus::item('i_draft', 'The first title')]);
        $this->asked($this->previewOf($menu));
        $before = $this->rendered();
        $this->draftOf($menu, [Menus::item('i_draft', 'The second title')]);

        $after = $this->rendered();

        self::assertSame(
            ['before the change' => 'The first title', 'after it' => 'The second title'],
            ['before the change' => $this->titleIn($before), 'after it' => $this->titleIn($after)]
        );
    }

    public function testAnAddressWithOneCharacterAlteredIsNotFoundAndNothingIsRendered(): void
    {
        $menu = Menus::inHeader('Preview forged', [Menus::item('i_live', 'What is published')]);
        $this->draftOf($menu, [Menus::item('i_draft', 'What is drafted')]);

        $identifier = $this->askUncached($this->altered($this->previewOf($menu)));

        self::assertSame(
            ['status' => 404, 'a menu rendered' => false, 'a body at all' => '', 'kept by the page cache' => false],
            [
                'status' => $this->answer()->getHttpResponseCode(),
                'a menu rendered' => str_contains($this->answerBody(), 'data-mm'),
                'a body at all' => $this->answerBody(),
                'kept by the page cache' => $this->isCached($identifier),
            ]
        );
    }

    #[Config(MenuSwitchInterface::XML_PATH_ENABLED, 0, ScopeInterface::SCOPE_STORE, 'default')]
    public function testAStoreViewTheMenuIsSwitchedOffInSaysSoRatherThanShowingAnEmptyMenu(): void
    {
        $menu = Menus::inHeader('Preview switched off', [Menus::item('i_live', 'What is published')]);
        $this->draftOf($menu, [Menus::item('i_draft', 'What is drafted')]);

        $this->askUncached($this->previewOf($menu));

        $body = $this->answerBody();
        self::assertSame(
            ['status' => 200, 'says the menu is not shown here' => true, 'a bar rendered' => false],
            [
                'status' => $this->answer()->getHttpResponseCode(),
                'says the menu is not shown here' => str_contains($body, 'data-mm-preview="off"'),
                'a bar rendered' => str_contains($body, 'mm__bar'),
            ]
        );
    }

    public function testNoPageOfTheShopCarriesTheScriptOfARenderOrAnOriginToTellAnythingTo(): void
    {
        Menus::inHeader('Preview on no page', [Menus::item('i_live', 'What is published')]);

        $this->askUncached('/');

        $body = $this->answerBody();
        self::assertSame(
            [
                'the menu of the shop' => true,
                'the script of a render' => false,
                'an origin to tell anything to' => false,
            ],
            [
                'the menu of the shop' => str_contains($body, 'data-mm='),
                'the script of a render' => str_contains($body, self::SCRIPT),
                'an origin to tell anything to' => str_contains($body, self::TELLS),
            ]
        );
    }

    /**
     * The origin a render was told to tell what was done in the menu
     *
     * @param string $html
     * @return string '' when the render names none
     */
    private function toldToTell(string $html): string
    {
        preg_match('#<script[^>]*\b' . self::TELLS . '="([^"]*)"#', $html, $found);

        return $found[1] ?? '';
    }

    /**
     * Replace the tree of a menu's draft
     *
     * @param MenuInterface $menu
     * @param list<array<string, mixed>> $items The bar's items, as the stored tree holds them
     * @return void
     */
    private function draftOf(MenuInterface $menu, array $items): void
    {
        Menus::get(VersionEditingInterface::class)->saveDraft(
            $menu->getId(),
            Menus::get(TreeParserInterface::class)->parse((string)json_encode(['v' => 1, 'kids' => $items])),
            self::ACTOR
        );
    }

    /**
     * Put the facts of an address into the request in progress, as a browser asking for it does
     */
    private function asked(string $url): void
    {
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
        foreach ($query as $name => $value) {
            $request->setParam((string)$name, $value);
        }
    }

    /**
     * Render the draft the request's address asks for, through a block of its own, as a fresh request does
     */
    private function rendered(): string
    {
        Menus::newRequest();
        $block = Menus::get(LayoutFactory::class)->create()->createBlock(Preview::class);
        self::assertInstanceOf(Preview::class, $block);

        return $block->toHtml();
    }

    /**
     * The title of the one entry a render holds
     */
    private function titleIn(string $html): string
    {
        preg_match('#<span class="mm__link">([^<]*)#', $html, $found);

        return $found[1] ?? '';
    }

    /**
     * The address the editor of a menu shows its preview at, signed as the editor's page signs it
     */
    private function previewOf(MenuInterface $menu): string
    {
        return Menus::get(PreviewAddressInterface::class)
            ->urlOf($menu->getId(), Menus::STORE_VIEW, self::EDITOR);
    }

    /**
     * The same address with the last character of its signature changed
     */
    private function altered(string $url): string
    {
        parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
        $signature = is_string($query['sig'] ?? null) ? $query['sig'] : '';
        $query['sig'] = substr($signature, 0, -1) . (str_ends_with($signature, '0') ? '1' : '0');

        return (string)parse_url($url, PHP_URL_PATH) . '?' . http_build_query($query);
    }

    /**
     * What the storefront holds of every menu: the written documents, the header's menus, the stale marks and the
     * versions, as one value that changes the moment any row does
     */
    private function storedState(): string
    {
        $connection = Menus::get(ResourceConnection::class)->getConnection();
        $rows = [];
        foreach (self::STORED as $table) {
            $rows[$table] = $connection->fetchAll(
                $connection->select()->from($connection->getTableName($table))
            );
        }

        return hash('sha256', (string)json_encode($rows));
    }

    /**
     * The application's event manager, keeping a note of every cache cleaning it dispatches
     */
    private function recordedEvents(): RecordingEventManager
    {
        $events = new RecordingEventManager(Menus::get(ManagerInterface::class));
        $objects = Bootstrap::getObjectManager();
        self::assertInstanceOf(TestObjectManager::class, $objects);
        $objects->addSharedInstance($events, ManagerInterface::class, true);

        return $events;
    }
}
