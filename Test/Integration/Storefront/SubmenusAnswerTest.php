<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenu\Model\Written\WrittenHeadsInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenStorageInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\RecordingEventManager;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuFrontend\Block\Menu;
use Hryvinskyi\MegaMenuFrontend\Model\Render\SubmenusAddress;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\AskedAddresses;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PanelShop as Shop;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PrintedNav;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\Pdo\Mysql;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\View\LayoutFactory;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager as TestObjectManager;
use Magento\TestFramework\TestCase\AbstractController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;

/**
 * The address the submenus are asked from, asked through the application: each visitor is answered with the
 * submenus of their own variant, as a fragment the page cache keeps and tags like a page
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(true), Cache('full_page', true)]
class SubmenusAnswerTest extends AbstractController
{
    use AskedAddresses;

    private const WHOLESALE = 2;
    private const HEADER_SLOT_TABLE = '`hryvinskyi_mega_menu_header`';
    private const SHOW_EMPTY_CATEGORIES = 'hryvinskyi_mega_menu/catalog/empty';

    /**
     * A print name of the shape element ids carry, which no page of the menu wrote into its address
     */
    private const A_PRINT_NO_PAGE_WROTE = 'x1';

    /**
     * Log the customer out through a session bound to the session in progress: a dispatch starts the session again,
     * and the object a test logged in with no longer writes to it
     */
    protected function tearDown(): void
    {
        $session = Menus::create(CustomerSession::class);
        $session->logout();
        $session->clearStorage();
        parent::tearDown();
    }

    public function testAGuestIsAnsweredWithEverySubmenuOfTheirVariantInATaggedFragmentThePageCacheKeeps(): string
    {
        $menu = $this->menuWithAPanelHiddenFromWholesale();
        $queries = $this->profiled(fn (): string => $this->askUncached($this->addressOf($menu)));
        [$identifier, $statements] = $queries;

        self::assertSame(
            [
                'status' => 200,
                'the panels it fills' => ['i_bags', 'i_trade'],
                'a page around it' => false,
                'kept by the page cache' => true,
                'the submenus tag' => true,
                'the header tag' => true,
                'indexed by search engines' => 'noindex',
                'reads the header slot' => false,
            ],
            [
                'status' => $this->answer()->getHttpResponseCode(),
                'the panels it fills' => $this->filledEntries($menu),
                'a page around it' => str_contains($this->answerBody(), '<body'),
                'kept by the page cache' => $this->isCached($identifier),
                'the submenus tag' => in_array(Menus::tags()->ofSubmenus($menu->getId()), $this->answerTags(), true),
                'the header tag' => in_array(Menus::tags()->ofHeader(Menus::STORE_VIEW), $this->answerTags(), true),
                'indexed by search engines' => $this->answerHeader('X-Robots-Tag'),
                'reads the header slot' => array_filter(
                    $statements,
                    static fn (string $query): bool => str_contains($query, self::HEADER_SLOT_TABLE)
                ) !== [],
            ]
        );

        return $this->answerBody();
    }

    #[DataFixture(CustomerFixture::class, ['group_id' => self::WHOLESALE], as: 'wholesaler')]
    public function testAWholesaleCustomerIsAnsweredWithoutThePanelARuleHidesFromWholesale(): void
    {
        $menu = $this->menuWithAPanelHiddenFromWholesale();
        Menus::get(CustomerSession::class)->loginById(Shop::id('wholesaler'));

        $this->askUncached($this->addressOf($menu));

        self::assertSame(['i_bags'], $this->filledEntries($menu));
    }

    #[Depends('testAGuestIsAnsweredWithEverySubmenuOfTheirVariantInATaggedFragmentThePageCacheKeeps')]
    public function testAParameterTheAddressDoesNotKnowChangesNothingInTheAnswer(string $answer): void
    {
        $menu = $this->menuWithAPanelHiddenFromWholesale();

        $this->askUncached($this->addressOf($menu) . '&colour=red&menu_id=1');

        self::assertSame($answer, $this->answerBody());
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function refusals(): array
    {
        return [
            'a POST' => ['POST', true],
            'a menu that is not live' => ['GET', false],
        ];
    }

    #[DataProvider('refusals')]
    public function testTheAddressIsNotFoundForAnythingButAGetOfALiveMenu(string $method, bool $live): void
    {
        $menu = $this->menuWithAPanelHiddenFromWholesale();
        $address = $live ? $this->addressOf($menu) : $this->addressNaming('no-such-menu');

        $this->askUncached($address, $method);

        self::assertSame(
            ['status' => 404, 'a submenu' => false],
            ['status' => $this->answer()->getHttpResponseCode(), 'a submenu' => $this->filledEntries($menu) !== []]
        );
    }

    public function testAnAddressWhoseFactsChangedAfterItWasSignedIsNotFoundAndIsNotKeptByThePageCache(): void
    {
        $menu = $this->menuWithAPanelHiddenFromWholesale();

        $identifier = $this->askUncached($this->addressOf($menu) . '&print=' . self::A_PRINT_NO_PAGE_WROTE);

        self::assertSame(
            ['status' => 404, 'a submenu printed' => false, 'kept by the page cache' => false],
            [
                'status' => $this->answer()->getHttpResponseCode(),
                'a submenu printed' => str_contains($this->answerBody(), 'data-mm-for'),
                'kept by the page cache' => $this->isCached($identifier),
            ]
        );
    }

    public function testAnAddressAskedWhereTheMenuIsLiveButNotWrittenIsNotFoundAndWritesAndPurgesNothing(): void
    {
        $events = new RecordingEventManager(Menus::get(ManagerInterface::class));
        $objects = Bootstrap::getObjectManager();
        self::assertInstanceOf(TestObjectManager::class, $objects);
        $objects->addSharedInstance($events, ManagerInterface::class, true);
        $menu = $this->menuWithAPanelHiddenFromWholesale();
        $written = Menus::get(WrittenStorageInterface::class);
        $heads = Menus::get(WrittenHeadsInterface::class);
        $this->askUncached($this->addressOf($menu));
        $whereWritten = $this->answer()->getHttpResponseCode();
        $written->delete($menu->getId(), Menus::STORE_VIEW);
        $cleaned = count($events->cleanings());
        Menus::newRequest();
        $this->answer()->clearBody();

        $this->askUncached($this->addressOf($menu));

        self::assertSame(
            [
                'status where the menu is written' => 200,
                'status where it is not' => 404,
                'written by the request' => false,
                'tags handed to the page caches' => [],
            ],
            [
                'status where the menu is written' => $whereWritten,
                'status where it is not' => $this->answer()->getHttpResponseCode(),
                'written by the request' => $heads->head($menu->getId(), Menus::STORE_VIEW) !== null,
                'tags handed to the page caches' => array_slice($events->cleanings(), $cleaned),
            ]
        );
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function categoryPages(): array
    {
        return [
            'the page of the category the rule names' => ['bags', true],
            'the page of another category' => ['shoes', false],
        ];
    }

    #[
        Config(self::SHOW_EMPTY_CATEGORIES, 'show'),
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-answer-bags'], as: 'bags'),
        DataFixture(CategoryFixture::class, ['name' => 'Shoes', 'url_key' => 'mm-answer-shoes'], as: 'shoes'),
    ]
    #[DataProvider('categoryPages')]
    public function testAMenuWithARuleAboutTheCategoryPageIsAskedForThePageViewedAndAnsweredForIt(
        string $category,
        bool $shown
    ): void {
        $bagsOnly = Menus::links('b_bags_only', '', [
            Menus::link('l_bags_only', 'For bags', Menus::toAddress('/mm-answer-bags-only')),
        ]);
        $bagsOnly['cond'] = Menus::rule('category_page', '==', (string)Shop::id('bags'));
        $menu = Menus::inHeader('Answer per page', [
            Menus::mega(Menus::item('i_more', 'More'), [Menus::column('c_more', 12, [$bagsOnly])]),
        ], ['submenus' => 'needed']);
        $address = $this->addressPrintedOn($menu, Shop::id($category));

        $this->askUncached($address);

        self::assertSame(
            ['the address names the page' => true, 'the link only the page of Bags is shown' => $shown],
            [
                'the address names the page' => str_contains($address, 'type=category')
                    && str_contains($address, 'category=' . Shop::id($category)),
                'the link only the page of Bags is shown' => str_contains($this->answerBody(), '/mm-answer-bags-only'),
            ]
        );
    }

    /**
     * A header menu of three items: Bags with a panel, Trade with a panel a rule hides from Wholesale, and a link
     */
    private function menuWithAPanelHiddenFromWholesale(): MenuInterface
    {
        return Menus::inHeader('Answer menu', [
            Menus::panel(Menus::item('i_bags', 'Bags', Menus::toAddress('/mm-answer-bags'))),
            Menus::panel(Menus::item(
                'i_trade',
                'Trade',
                Menus::toAddress('/mm-answer-trade'),
                Menus::rule('customer_group', '!=', (string)self::WHOLESALE)
            )),
            Menus::item('i_new', 'New in', Menus::toAddress('/mm-answer-new')),
        ], ['submenus' => 'needed']);
    }

    /**
     * The address a page of no particular type names for the header's print of a menu
     */
    private function addressOf(MenuInterface $menu): string
    {
        return $this->addressNaming($menu->getCode());
    }

    /**
     * The address, signed as a page signs it, that names a menu by its identifier
     */
    private function addressNaming(string $menuCode): string
    {
        return Menus::get(SubmenusAddress::class)->urlOf($menuCode, '', '', null, null);
    }

    /**
     * The address the header's print of a menu names on the page of a category
     */
    private function addressPrintedOn(MenuInterface $menu, int $categoryId): string
    {
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setRouteName('catalog')->setControllerName('category')->setActionName('view');
        $request->setParam('id', $categoryId);
        Menus::newRequest();
        $block = Menus::get(LayoutFactory::class)->create()->createBlock(Menu::class);
        self::assertInstanceOf(Menu::class, $block);
        $submenus = PrintedNav::of($block->toHtml())->config()['submenus'] ?? null;
        $request->setParam('id', null);
        $request->setRouteName('')->setModuleName('')->setControllerName('')->setActionName('');
        Menus::newRequest();
        self::assertIsArray($submenus);
        self::assertIsString($submenus['url'] ?? null);

        return $submenus['url'];
    }

    /**
     * The keys of the entries whose panels the answer fills
     *
     * @return list<string>
     */
    private function filledEntries(MenuInterface $menu): array
    {
        preg_match_all(
            '/<div data-mm-for="mm-' . preg_quote($menu->getCode(), '/') . '-p-([^"]+)"/',
            $this->answerBody(),
            $found
        );

        return $found[1];
    }

    /**
     * Run something with the query profiler of the default connection on
     *
     * @template T
     * @param callable(): T $run
     * @return array{T, list<string>} What it gave, and the queries it ran
     */
    private function profiled(callable $run): array
    {
        $connection = Menus::get(ResourceConnection::class)->getConnection();
        self::assertInstanceOf(Mysql::class, $connection);
        $profiler = $connection->getProfiler();
        $profiler->setEnabled(true);
        $profiler->clear();
        try {
            $result = $run();
            $profiles = $profiler->getQueryProfiles();
        } finally {
            $profiler->setEnabled(false);
        }
        $queries = [];
        foreach (is_array($profiles) ? $profiles : [] as $profile) {
            self::assertInstanceOf(\Zend_Db_Profiler_Query::class, $profile);
            $queries[] = $profile->getQuery();
        }

        return [$result, $queries];
    }
}
