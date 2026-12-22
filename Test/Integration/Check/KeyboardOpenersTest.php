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
use Hryvinskyi\MegaMenuApi\Api\Preview\KeptDraftsInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\DraftContentFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\MenuVersionsInterface;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PanelShop;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\Catalog\Test\Fixture\Category;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The checks the editor runs in an admin request look at the storefront's own markup: the shop's pool of checks reads
 * the draft a screen kept for the preview, prints its bar through the storefront's templates for the store view, and
 * counts the tops whose submenu a button opens
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(true)]
class KeyboardOpenersTest extends TestCase
{
    #[
        DataFixture(Category::class, as: 'group'),
        DataFixture(Category::class, ['parent_id' => '$group.id$', 'position' => 1], as: 'branch'),
        DataFixture(Category::class, ['parent_id' => '$branch.id$']),
        DataFixture(Category::class, ['parent_id' => '$group.id$', 'position' => 2]),
    ]
    public function testThePoolCountsBothAnExplicitDropdownAndACategorySubmenuBeforeALeaf(): void
    {
        $menu = Menus::inHeader('Keys', [Menus::item('i_home', 'Home', Menus::toAddress('/'))]);
        $tree = Menus::get(TreeParserInterface::class)->parse((string) json_encode(['v' => 1, 'kids' => [
            Menus::dropdown(
                Menus::item('i_bags', 'Bags', Menus::toAddress('/bags')),
                [Menus::item('i_totes', 'Totes', Menus::toAddress('/totes'))]
            ),
            Menus::item('i_sale', 'Sale', Menus::toAddress('/sale')),
            Menus::block('g_top', 'cats', [
                'root' => Menus::toCategory(PanelShop::id('group')),
                'depth' => 2,
                'hideEmpty' => false,
                'sort' => 'pos',
            ]),
        ]]));
        $design = Menus::get(MenuVersionsInterface::class)->draftOf($menu->getId())->getDesign();
        self::assertNotNull($design);
        $content = Menus::get(DraftContentFactoryInterface::class)->create($tree, $design);
        $token = Menus::get(KeptDraftsInterface::class)->keep($menu->getId(), $content);

        $findings = Menus::get(MenuChecksInterface::class)->run(
            Menus::get(CheckSubjectFactoryInterface::class)->create(
                $menu->getId(),
                $content,
                [Menus::STORE_VIEW],
                $token
            )
        );

        self::assertSame(
            [['keyboard_openers', 'ok', null, null, ['items' => 2]]],
            array_values(array_map(
                static fn (FindingInterface $finding): array => [
                    $finding->getCode(),
                    $finding->getTone()->value,
                    $finding->getPartId(),
                    $finding->getStoreId(),
                    $finding->getFacts(),
                ],
                array_filter(
                    $findings,
                    static fn (FindingInterface $finding): bool => $finding->getCode() === 'keyboard_openers'
                )
            ))
        );
    }
}
