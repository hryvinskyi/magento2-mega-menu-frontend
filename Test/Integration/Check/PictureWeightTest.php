<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Check;

use Hryvinskyi\MegaMenuApi\Api\Check\CheckSubjectFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Check\MenuChecksInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\KeptDraftsInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\DraftContentFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\MenuVersionsInterface;
use Hryvinskyi\MegaMenuFrontend\Block\Menu;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PanelShop as Shop;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PrintedNav;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The shop's pool of checks weighs a panel by the pictures the storefront prints in it: a panel of two tabs, each
 * with the products of its category beside the same banner, is counted as the tab that prints the most
 */
#[
    AppIsolation(true),
    DbIsolation(true),
    DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-weight-bags'], as: 'bags'),
    DataFixture(
        CategoryFixture::class,
        ['name' => 'Belts', 'url_key' => 'mm-weight-belts', 'parent_id' => '$bags.id$', 'position' => 1],
        as: 'belts'
    ),
    DataFixture(
        CategoryFixture::class,
        ['name' => 'Totes', 'url_key' => 'mm-weight-totes', 'parent_id' => '$bags.id$', 'position' => 2],
        as: 'totes'
    ),
    DataFixture(
        ProductFixture::class,
        ['category_ids' => ['$belts.id$'], 'media_gallery_entries' => [[]]],
        as: 'belt'
    ),
    DataFixture(
        ProductFixture::class,
        ['category_ids' => ['$totes.id$'], 'media_gallery_entries' => [[]]],
        as: 'tote'
    ),
    DataFixture(
        ProductFixture::class,
        ['category_ids' => ['$totes.id$'], 'media_gallery_entries' => [[]]],
        as: 'shopper'
    ),
]
class PictureWeightTest extends TestCase
{
    protected function tearDown(): void
    {
        Shop::removePictures();
    }

    #[AppArea('frontend')]
    public function testThePicturesCountedAreThoseTheStorefrontPrintsInTheHeaviestTab(): void
    {
        $items = [$this->panel()];
        $finding = $this->weightOf(Menus::inHeader('Weight', $items), $items);

        Menus::newRequest();
        $block = Menus::get(LayoutInterface::class)->createBlock(Menu::class);
        self::assertInstanceOf(Menu::class, $block);
        $nav = PrintedNav::of($block->toHtml());
        $printed = array_map(
            static fn (\DOMElement $tab): int => count(array_unique(array_map(
                static fn (\DOMElement $picture): string => $picture->getAttribute('src'),
                $nav->all('.//img', $tab)
            ))),
            $nav->all('.//*[@role="tabpanel"]', $nav->item('i_bags'))
        );

        self::assertSame([2, 3], $printed);
        self::assertSame(['i_bags', 3, 'tab'], $this->figures($finding));
        self::assertGreaterThan(0, $finding->getFacts()['kb'] ?? null);
    }

    #[AppArea('adminhtml')]
    public function testAnAdminRequestCountsThemAsTheStorefrontDoes(): void
    {
        $items = [$this->panel()];

        self::assertSame(
            ['i_bags', 3, 'tab'],
            $this->figures($this->weightOf(Menus::inHeader('Weight', $items), $items))
        );
    }

    /**
     * An item whose panel has a tab for each subcategory of the bags, with its newest products beside a banner
     *
     * @return array<string, mixed>
     */
    private function panel(): array
    {
        Shop::ready(
            [Shop::id('bags'), Shop::id('belts'), Shop::id('totes')],
            [Shop::id('belt'), Shop::id('tote'), Shop::id('shopper')]
        );

        return Menus::tabs(
            Menus::item('i_bags', 'Bags', Menus::toCategory(Shop::id('bags'))),
            Shop::id('bags'),
            [
                Menus::column('c_new', 8, [
                    Menus::block('b_new', 'products', ['src' => 'new', 'cat' => ['k' => 'tab'], 'n' => 4]),
                ]),
                Menus::column('c_banner', 4, [
                    Menus::block('b_summer', 'banner', [
                        'img' => ['file' => Shop::picture(600, 300), 'w' => 300, 'h' => 150],
                        'alt' => ['*' => 'A beach'],
                        'link' => Menus::toAddress('/mm-summer'),
                    ]),
                ]),
            ]
        );
    }

    /**
     * What the pool finds about the pictures of a draft of these items, kept as the editor keeps the one on its screen
     *
     * @param MenuInterface $menu
     * @param list<array<string, mixed>> $items
     * @return FindingInterface
     */
    private function weightOf(MenuInterface $menu, array $items): FindingInterface
    {
        $design = Menus::get(MenuVersionsInterface::class)->draftOf($menu->getId())->getDesign();
        self::assertNotNull($design);
        $content = Menus::get(DraftContentFactoryInterface::class)->create(
            Menus::get(TreeParserInterface::class)->parse((string)json_encode(['v' => 1, 'kids' => $items])),
            $design
        );
        $found = array_values(array_filter(
            Menus::get(MenuChecksInterface::class)->run(Menus::get(CheckSubjectFactoryInterface::class)->create(
                $menu->getId(),
                $content,
                [Menus::STORE_VIEW],
                Menus::get(KeptDraftsInterface::class)->keep($menu->getId(), $content)
            )),
            static fn (FindingInterface $finding): bool => $finding->getCode() === 'picture_weight'
        ));
        self::assertCount(1, $found);

        return $found[0];
    }

    /**
     * The panel a finding names, how many pictures it counts and what they are counted for
     *
     * @param FindingInterface $finding
     * @return array{string|null, string|int|bool|null, string|int|bool|null}
     */
    private function figures(FindingInterface $finding): array
    {
        $facts = $finding->getFacts();

        return [$finding->getPartId(), $facts['pictures'] ?? null, $facts['per'] ?? null];
    }
}
