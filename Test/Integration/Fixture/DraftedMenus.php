<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\KeptDraftsInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\PreviewAddressInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\DraftContentFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\MenuVersionsInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\VersionEditingInterface;

/**
 * A menu's draft, written through the engine's contracts as the screen that edits one writes it or kept for the
 * preview as that screen keeps the draft it shows, and the address that screen shows the draft's render at
 *
 * For a test of the storefront that reads a draft rather than what is published: both go through the published
 * contracts, so a test holds no knowledge of how a draft is stored or how an address is signed.
 */
trait DraftedMenus
{
    /**
     * Replace the tree of a menu's draft, its Design kept, saved as the admin the fixtures act as
     *
     * @param MenuInterface $menu
     * @param list<array<string, mixed>> $items The bar's items, as the stored tree holds them
     * @return void
     */
    private function draftOf(MenuInterface $menu, array $items): void
    {
        $tree = PublishedMenus::get(TreeParserInterface::class)
            ->parse((string)json_encode(['v' => 1, 'kids' => $items]));
        $design = PublishedMenus::get(MenuVersionsInterface::class)->draftOf($menu->getId())->getDesign();
        self::assertNotNull($design);
        PublishedMenus::get(VersionEditingInterface::class)->saveDraft(
            $menu->getId(),
            PublishedMenus::get(DraftContentFactoryInterface::class)->create($tree, $design),
            'admin'
        );
    }

    /**
     * Keep a draft of a menu for the preview, as the editor keeps the draft on its screen, with the Design of the
     * saved draft, and answer the token it is kept under
     *
     * @param MenuInterface $menu
     * @param list<array<string, mixed>> $items The bar's items, as the stored tree holds them
     * @return string
     */
    private function keptDraftOf(MenuInterface $menu, array $items): string
    {
        $tree = PublishedMenus::get(TreeParserInterface::class)
            ->parse((string)json_encode(['v' => 1, 'kids' => $items]));
        $design = PublishedMenus::get(MenuVersionsInterface::class)->draftOf($menu->getId())->getDesign();
        self::assertNotNull($design);

        return PublishedMenus::get(KeptDraftsInterface::class)->keep(
            $menu->getId(),
            PublishedMenus::get(DraftContentFactoryInterface::class)->create($tree, $design)
        );
    }

    /**
     * The address the editor of a menu shows its draft's render at, signed as the editor's page signs it
     *
     * @param MenuInterface $menu
     * @param string $editorOrigin The origin of the document that shows the render
     * @return string
     */
    private function previewOf(MenuInterface $menu, string $editorOrigin): string
    {
        return PublishedMenus::get(PreviewAddressInterface::class)
            ->urlOf($menu->getId(), PublishedMenus::STORE_VIEW, $editorOrigin);
    }
}
