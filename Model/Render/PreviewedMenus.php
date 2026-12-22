<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\DraftMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\KeptDraftMenuInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The menu a render of a draft draws
 *
 * With the token a draft on the editor's screen is kept under, it is that draft, written for the store view; without
 * one, the menu's saved draft. A token that is not live — never issued, over its life, or kept for another menu —
 * draws nothing rather than the saved draft, so the caller can say the draft it was asked for is gone instead of
 * drawing the saved one as if it were the draft on the screen.
 */
class PreviewedMenus
{
    /**
     * @param DraftMenuInterface $drafts
     * @param KeptDraftMenuInterface $kept
     */
    public function __construct(
        private readonly DraftMenuInterface $drafts,
        private readonly KeptDraftMenuInterface $kept
    ) {
    }

    /**
     * Get the menu a render draws
     *
     * It holds the columns that have no block yet; the page takes them out of the menu a visitor would walk.
     *
     * @param string|null $token The token the draft on the editor's screen is kept under; null for the saved draft
     * @param int $menuId
     * @param int $storeId
     * @return WrittenMenuInterface|null Null for a token that is not live
     * @throws NoSuchEntityException When the menu, or its saved draft, is gone
     * @throws \JsonException When a text of the draft cannot be encoded
     */
    public function menuOf(?string $token, int $menuId, int $storeId): ?WrittenMenuInterface
    {
        if ($token === null) {
            return $this->savedOf($menuId, $storeId);
        }

        return $this->kept->editedMenuOf($token, $menuId, $storeId);
    }

    /**
     * Get the menu's saved draft, which a render draws in place of a kept draft that is gone
     *
     * @param int $menuId
     * @param int $storeId
     * @return WrittenMenuInterface
     * @throws NoSuchEntityException When the menu, or its saved draft, is gone
     * @throws \JsonException When a text of the draft cannot be encoded
     */
    public function savedOf(int $menuId, int $storeId): WrittenMenuInterface
    {
        return $this->drafts->editedMenuOf($menuId, $storeId);
    }
}
