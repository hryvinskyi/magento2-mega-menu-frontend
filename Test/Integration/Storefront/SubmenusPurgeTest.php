<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenu\Test\Integration\Fixture\ScheduledJobs;
use Hryvinskyi\MegaMenuApi\Api\MenuManagementInterface;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\AskedAddresses;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\ResourceModel\Category as CategoryResource;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Framework\Cache\CacheConstants;
use Magento\Framework\DataObject;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Registry;
use Magento\PageCache\Model\Cache\Type as FullPageCache;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;
use PHPUnit\Framework\Attributes\Depends;

/**
 * A page whose submenus are loaded when first needed and the answer of its submenus are kept apart by the built-in
 * page cache: a change inside a submenu purges the answer and no page, a change of the bar purges the pages
 *
 * The page, the answer and the changes are each asked in an application of their own, as requests of a shop are;
 * what they share is committed, so that the scheduled jobs see the changes as they see an admin's, and it is
 * removed once the last of them has run.
 */
#[AppArea('frontend'), AppIsolation(true), DbIsolation(false), Cache('full_page', true)]
class SubmenusPurgeTest extends AbstractController
{
    use AskedAddresses;

    private const SHOW_EMPTY_CATEGORIES = 'hryvinskyi_mega_menu/catalog/empty';
    private const ACTOR = 'admin';
    private const CONFIG = '#<script type="application/json" data-mm-config>(.*?)</script>#s';

    /**
     * What the tests of the class made and committed, removed after the last
     *
     * @var array{menus: list<int>, categories: list<array{CategoryFixture, DataObject}>}
     */
    private static array $made = ['menus' => [], 'categories' => []];

    public static function tearDownAfterClass(): void
    {
        $tags = [];
        foreach (self::$made['menus'] as $menuId) {
            $tags[] = Menus::tags()->ofMenu($menuId);
            $tags[] = Menus::tags()->ofSubmenus($menuId);
            Menus::get(MenuManagementInterface::class)->delete($menuId, self::ACTOR);
        }
        $registry = Menus::get(Registry::class);
        $registry->register('isSecureArea', true, true);
        try {
            foreach (array_reverse(self::$made['categories']) as [$fixture, $category]) {
                $fixture->revert($category);
            }
        } finally {
            $registry->unregister('isSecureArea');
        }
        if ($tags !== []) {
            Menus::get(FullPageCache::class)->clean(CacheConstants::CLEANING_MODE_MATCHING_ANY_TAG, $tags);
        }
        ScheduledJobs::forgetMarks();
        self::$made = ['menus' => [], 'categories' => []];
        parent::tearDownAfterClass();
    }

    /**
     * @return array{menu: int, bags: int, totes: int, page: string, address: string}
     */
    #[Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testThePageIsKeptWithTheTagOfTheBarAndWithoutTheTagOfTheSubmenus(): array
    {
        $bags = $this->category('Bags', 'mm-purge-bags%uniqid%');
        $totes = $this->category('Totes', 'mm-purge-totes%uniqid%');
        $menu = Menus::inHeader('Purge menu', [
            Menus::mega(['id' => 'i_bags', 'k' => 'item', 'link' => Menus::toCategory($bags)], [
                Menus::column('c_bags', 12, [Menus::links('b_kinds', 'Kinds', [
                    ['id' => 'l_totes', 'k' => 'link', 'link' => Menus::toCategory($totes)],
                ])]),
            ]),
        ], ['submenus' => 'needed']);
        self::$made['menus'][] = $menu->getId();

        $page = $this->askUncached('/');

        $tags = $this->answerTags();
        self::assertSame(
            ['kept' => true, 'the bar tag' => true, 'the submenus tag' => false],
            [
                'kept' => $this->isCached($page),
                'the bar tag' => in_array(Menus::tags()->ofMenu($menu->getId()), $tags, true),
                'the submenus tag' => in_array(Menus::tags()->ofSubmenus($menu->getId()), $tags, true),
            ]
        );

        return [
            'menu' => $menu->getId(),
            'bags' => $bags,
            'totes' => $totes,
            'page' => $page,
            'address' => $this->addressInThePage(),
        ];
    }

    /**
     * @param array{menu: int, bags: int, totes: int, page: string, address: string} $made
     * @return array{menu: int, bags: int, totes: int, page: string, address: string, answer: string}
     */
    #[Depends('testThePageIsKeptWithTheTagOfTheBarAndWithoutTheTagOfTheSubmenus')]
    public function testTheAnswerOfItsSubmenusIsKeptWithTheTagOfTheSubmenus(array $made): array
    {
        $answer = $this->askUncached($made['address']);

        self::assertSame(
            ['kept' => true, 'the submenus tag' => true, 'the category shown inside' => true],
            [
                'kept' => $this->isCached($answer),
                'the submenus tag' => in_array(Menus::tags()->ofSubmenus($made['menu']), $this->answerTags(), true),
                'the category shown inside' => str_contains($this->answerBody(), 'data-mm-target="c' . $made['totes']),
            ]
        );

        return $made + ['answer' => $answer];
    }

    /**
     * @param array{menu: int, bags: int, totes: int, page: string, address: string, answer: string} $made
     */
    #[Depends('testTheAnswerOfItsSubmenusIsKeptWithTheTagOfTheSubmenus')]
    #[Config(self::SHOW_EMPTY_CATEGORIES, 'show')]
    public function testACategoryShownOnlyInsideASubmenuPurgesTheAnswerAndNoPageWhileABarItemPurgesThePages(
        array $made
    ): void {
        ScheduledJobs::forgetMarks();

        $this->rename($made['totes'], 'Tote bags');
        ScheduledJobs::twoRuns();
        $afterTheSubmenu = [
            'the page' => $this->isCached($made['page']),
            'the answer' => $this->isCached($made['answer']),
        ];
        $this->rename($made['bags'], 'Handbags');
        ScheduledJobs::twoRuns();

        self::assertSame(
            [
                'after a category inside a submenu was renamed' => ['the page' => true, 'the answer' => false],
                'the page after the category of a bar item was renamed' => false,
            ],
            [
                'after a category inside a submenu was renamed' => $afterTheSubmenu,
                'the page after the category of a bar item was renamed' => $this->isCached($made['page']),
            ]
        );
    }

    /**
     * The address of the submenus the page's menu names in its config
     */
    private function addressInThePage(): string
    {
        self::assertSame(1, preg_match(self::CONFIG, $this->answerBody(), $found), 'The page holds no menu config.');
        $config = json_decode($found[1] ?? '', true, 8, JSON_THROW_ON_ERROR);
        $url = is_array($config) && is_array($config['submenus'] ?? null) ? ($config['submenus']['url'] ?? null) : null;
        self::assertIsString($url, 'The page names no address of its submenus.');

        return $url;
    }

    /**
     * Create a category the way the shop does, committed and removed after the last test of the class
     */
    private function category(string $name, string $urlKey): int
    {
        $fixture = Menus::get(CategoryFixture::class);
        $category = $fixture->apply(['name' => $name, 'url_key' => $urlKey]);
        self::assertInstanceOf(AbstractModel::class, $category);
        self::$made['categories'][] = [$fixture, $category];
        $id = $category->getId();
        self::assertIsNumeric($id);

        return (int)$id;
    }

    /**
     * Rename a category in the default scope, as an admin does
     */
    private function rename(int $categoryId, string $name): void
    {
        $category = Menus::get(CategoryRepositoryInterface::class)->get($categoryId, 0);
        self::assertInstanceOf(Category::class, $category);
        $category->setStoreId(0);
        $category->setName($name);
        Menus::get(CategoryResource::class)->save($category);
    }
}
