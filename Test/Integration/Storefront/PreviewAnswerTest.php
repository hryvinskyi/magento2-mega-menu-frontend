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
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\KeptDraftMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\KeptDraftsInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\PreviewAddressInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\PreviewVisitFactoryInterface;
use Hryvinskyi\MegaMenuFrontend\Block\Preview;
use Hryvinskyi\MegaMenuFrontend\Block\PreviewScript;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewAnswer;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\AskedAddresses;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\DraftedMenus;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PanelShop;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;
use Magento\Framework\View\LayoutFactory;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager as TestObjectManager;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * The address a draft is previewed at, asked through the application: it shows the draft of the store view it names
 * and never the published menu, as the visit it names, it is kept by nothing, it leaves the storefront exactly as it
 * was, and an address altered by one character is not found at all; the draft's own styles are printed with it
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
    use DraftedMenus;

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
     * The customer groups of a fresh installation: a visitor who has not signed in, and Wholesale
     */
    private const GUEST = 0;
    private const WHOLESALE = 2;
    private const RETAILER = 3;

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
        $address = $this->previewOf($menu, self::EDITOR);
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
                'a page the page cache is told it may keep' => false,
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
                'a page the page cache is told it may keep' => Menus::get(LayoutInterface::class)->isCacheable(),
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
        $this->asked($this->previewOf($menu, self::EDITOR));
        $before = $this->rendered();
        $this->draftOf($menu, [Menus::item('i_draft', 'The second title')]);

        $after = $this->rendered();

        self::assertSame(
            ['before the change' => 'The first title', 'after it' => 'The second title'],
            ['before the change' => $this->titleIn($before), 'after it' => $this->titleIn($after)]
        );
    }

    public function testARenderOfTheDraftPrintsTheDraftsOwnStylesRatherThanLinkingTheLiveStylesheet(): void
    {
        $menu = Menus::inHeader('Preview styles', [
            Menus::with(Menus::item('i_live', 'What is published'), ['ds' => ['bg' => '#a13a1c']]),
        ]);
        $this->draftOf($menu, [
            Menus::with(Menus::item('i_draft', 'What is drafted'), ['ds' => ['bg' => '#1f3a2e']]),
        ]);
        $this->asked($this->previewOf($menu, self::EDITOR));

        $html = $this->rendered();

        preg_match_all('#<style[^>]*>(.*?)</style>#s', $html, $styles);
        $own = implode('', array_filter(
            $styles[1],
            static fn (string $style): bool => str_contains($style, 'data-mm-part')
        ));
        self::assertSame(
            [
                'the draft\'s own rules, inline' => true,
                'the published menu\'s' => false,
                'a link to the stylesheet the storefront serves' => false,
            ],
            [
                'the draft\'s own rules, inline' => str_contains($own, '[data-mm-part="i_draft"]')
                    && str_contains($own, '#1f3a2e'),
                'the published menu\'s' => str_contains($own, 'i_live'),
                'a link to the stylesheet the storefront serves' => str_contains($html, 'mega_menu/styles'),
            ]
        );
    }

    public function testAnAddressWithOneCharacterAlteredIsNotFoundAndNothingIsRendered(): void
    {
        $menu = Menus::inHeader('Preview forged', [Menus::item('i_live', 'What is published')]);
        $this->draftOf($menu, [Menus::item('i_draft', 'What is drafted')]);

        $identifier = $this->askUncached($this->altered($this->previewOf($menu, self::EDITOR)));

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

        $this->askUncached($this->previewOf($menu, self::EDITOR));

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

    #[
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-preview-bags'], as: 'bags'),
        DataFixture(
            ProductFixture::class,
            [
                'category_ids' => ['$bags.id$'],
                'price' => 40,
                'tier_prices' => [['customer_group_id' => self::RETAILER, 'qty' => 1, 'value' => 25]],
            ],
            as: 'tote'
        ),
    ]
    public function testAProductIsPricedForTheCustomerGroupThePreviewIsSeenAs(): void
    {
        PanelShop::ready([PanelShop::id('bags')], [PanelShop::id('tote')]);
        $this->rulePrice(PanelShop::id('tote'), self::WHOLESALE, 20);
        $menu = Menus::inHeader('Preview prices', [Menus::item('i_live', 'What is published')]);
        $token = $this->keptDraftOf($menu, [
            Menus::mega(Menus::item('i_bags', 'Bags', Menus::toAddress('/mm-bags')), [
                Menus::column('c_new', 12, [
                    Menus::block('b_new', 'products', [
                        'src' => 'new',
                        'cat' => Menus::toCategory(PanelShop::id('bags')),
                        'n' => 1,
                    ]),
                ]),
            ]),
        ]);

        self::assertSame(
            ['as a guest' => '40', 'by a price of the group' => '25', 'by a catalogue price rule' => '20'],
            [
                'as a guest' => $this->finalPriceSeen($menu, self::GUEST, $token),
                'by a price of the group' => $this->finalPriceSeen($menu, self::RETAILER, $token),
                'by a catalogue price rule' => $this->finalPriceSeen($menu, self::WHOLESALE, $token),
            ]
        );
    }

    public function testHeaderAndScriptShareOneDraftPerVisitEvenWhenTheTokenIsReplacedBetweenThem(): void
    {
        $menu = Menus::inHeader('Preview as a visit', [Menus::item('i_live', 'What is published')]);
        $token = $this->keptDraftOf($menu, [
            Menus::item('i_trade', 'Trade prices', null, Menus::rule('customer_group', '()', (string)self::WHOLESALE)),
            Menus::item('i_all', 'For everyone'),
        ]);
        $drafts = Menus::get(KeptDraftsInterface::class);
        $content = $drafts->contentOf($token, $menu->getId());
        self::assertNotNull($content);
        $source = Menus::get(KeptDraftMenuInterface::class);
        $reads = 0;
        $counter = $this->createStub(KeptDraftMenuInterface::class);
        $counter->method('editedMenuOf')->willReturnCallback(
            static function (string $key, int $menuId, int $storeId) use ($source, &$reads): ?WrittenMenuInterface {
                ++$reads;

                return $source->editedMenuOf($key, $menuId, $storeId);
            }
        );
        $objects = Bootstrap::getObjectManager();
        self::assertInstanceOf(TestObjectManager::class, $objects);
        $objects->addSharedInstance($counter, KeptDraftMenuInterface::class, true);

        $this->asked($this->previewAs($menu, self::GUEST) . '&draft=' . $token);
        $guest = $this->rendered();
        $next = $drafts->keep($menu->getId(), $content, $token);
        $guest .= $this->script();
        $guestReads = $reads;

        $this->asked($this->previewAs($menu, self::WHOLESALE) . '&draft=' . $next);
        $wholesale = $this->rendered() . $this->script();

        self::assertSame(
            [
                'guest draft reads' => 1,
                'as a guest' => ['for Wholesale' => false, 'for everyone' => true, 'hidden' => ['i_trade']],
                'wholesale draft reads' => 1,
                'as Wholesale' => ['for Wholesale' => true, 'for everyone' => true, 'hidden' => []],
            ],
            [
                'guest draft reads' => $guestReads,
                'as a guest' => $this->seenIn($guest),
                'wholesale draft reads' => $reads - $guestReads,
                'as Wholesale' => $this->seenIn($wholesale),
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
        $answer = Bootstrap::getObjectManager()->get(PreviewAnswer::class);
        if ($answer instanceof ResetAfterRequestInterface) {
            $answer->_resetState();
        }
        $block = Menus::get(LayoutFactory::class)->create()->createBlock(Preview::class);
        self::assertInstanceOf(Preview::class, $block);

        return $block->toHtml();
    }

    /**
     * Gives a product the price a catalogue price rule has for a customer group, on the days around today
     */
    private function rulePrice(int $productId, int $customerGroupId, int $price): void
    {
        $resource = Menus::get(ResourceConnection::class);
        foreach (['yesterday', 'today', 'tomorrow'] as $day) {
            $resource->getConnection()->insert($resource->getTableName('catalogrule_product_price'), [
                'rule_date' => (new \DateTimeImmutable($day))->format('Y-m-d'),
                'website_id' => 1,
                'customer_group_id' => $customerGroupId,
                'product_id' => $productId,
                'rule_price' => $price,
            ]);
        }
    }

    /**
     * The final price of the only product in a kept draft, as a visitor of a customer group sees it
     */
    private function finalPriceSeen(MenuInterface $menu, int $customerGroupId, string $token): string
    {
        $this->asked($this->previewAs($menu, $customerGroupId) . '&draft=' . $token);
        preg_match('#data-price-amount="([^"]+)"\s+data-price-type="finalPrice"#', $this->rendered(), $found);

        return $found[1] ?? '';
    }

    /**
     * The address of a menu's draft rendered as a visitor of a customer group sees the home page
     */
    private function previewAs(MenuInterface $menu, int $customerGroupId): string
    {
        $visit = Menus::get(PreviewVisitFactoryInterface::class)
            ->create($customerGroupId, '2026-12-10', '', null, null);

        return Menus::get(PreviewAddressInterface::class)
            ->urlOf($menu->getId(), Menus::STORE_VIEW, self::EDITOR, $visit);
    }

    /**
     * The script for the same request as the header
     */
    private function script(): string
    {
        $block = Menus::get(LayoutFactory::class)->create()->createBlock(PreviewScript::class);
        self::assertInstanceOf(PreviewScript::class, $block);

        return $block->toHtml();
    }

    /**
     * Which of the two parts a render shows, and the parts it says its visit hid
     *
     * @return array{'for Wholesale': bool, 'for everyone': bool, hidden: mixed}
     */
    private function seenIn(string $html): array
    {
        preg_match('#<script type="application/json" data-mm-hidden>(.*?)</script>#s', $html, $found);

        return [
            'for Wholesale' => str_contains($html, 'Trade prices'),
            'for everyone' => str_contains($html, 'For everyone'),
            'hidden' => json_decode($found[1] ?? 'null', true),
        ];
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
