<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\DraftMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\KeptDraftMenuInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewedMenus;
use PHPUnit\Framework\TestCase;

/**
 * The menu a render of a draft draws: the draft on the editor's screen when the address carries the token it was kept
 * under, the saved draft when it carries none, and nothing in place of a kept draft that is gone — so that the render
 * can say so rather than show the saved draft as if it were the one on the screen
 */
class PreviewedMenusTest extends TestCase
{
    private const MENU = 7;
    private const STORE = 3;
    private const TOKEN = 'aa11bb22cc33dd44ee55ff66aa11bb22cc33dd44ee55ff66aa11bb22cc33dd44';

    public function testATokenDrawsTheMenuKeptUnderItForTheMenuAndTheStoreView(): void
    {
        [$menus, $kept] = $this->menus();

        self::assertTrue($menus->menuOf(self::TOKEN, self::MENU, self::STORE) === $kept, 'the kept menu is drawn');
    }

    public function testNoTokenDrawsTheSavedDraftOfTheMenuForTheStoreView(): void
    {
        [$menus, , $saved] = $this->menus();

        self::assertTrue($menus->menuOf(null, self::MENU, self::STORE) === $saved, 'the saved draft is drawn');
    }

    public function testATokenNoLongerKeptDrawsNothingRatherThanTheSavedDraft(): void
    {
        [$menus] = $this->menus();

        self::assertNull($menus->menuOf(str_repeat('0', 64), self::MENU, self::STORE));
    }

    /**
     * The menus of a render over a draft kept under the token for the menu and the store view, and the saved draft
     *
     * @return array{PreviewedMenus, WrittenMenuInterface, WrittenMenuInterface}
     */
    private function menus(): array
    {
        $kept = $this->createStub(WrittenMenuInterface::class);
        $saved = $this->createStub(WrittenMenuInterface::class);
        $keptDrafts = $this->createStub(KeptDraftMenuInterface::class);
        $keptDrafts->method('editedMenuOf')->willReturnCallback(
            static fn (string $token, int $menuId, int $storeId): ?WrittenMenuInterface
                => [$token, $menuId, $storeId] === [self::TOKEN, self::MENU, self::STORE] ? $kept : null
        );
        $savedDrafts = $this->createStub(DraftMenuInterface::class);
        $savedDrafts->method('editedMenuOf')->willReturnCallback(
            static fn (int $menuId, int $storeId): WrittenMenuInterface
                => [$menuId, $storeId] === [self::MENU, self::STORE] ? $saved : throw new \LogicException('no draft')
        );

        return [new PreviewedMenus($savedDrafts, $keptDrafts), $kept, $saved];
    }
}
