<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\KeptDraftMenuInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The menu alone, for the draft on an editor's screen, which the script of a render swaps in without loading the page
 * again
 *
 * It is answered for the address the render's page was signed with, under the same permission and for the same life,
 * and for the store view and the visit that address names. The draft is the one kept under the token the request
 * carries, and only that one: a request with no token, or with one that is no longer live, is answered no menu, so
 * the script loads the page again rather than swapping in the saved draft as if it were the one on the screen. A
 * store view the menu is switched off in is answered an empty menu, as its page draws none. Declared not shared, so
 * that each answer reads the request in progress.
 *
 * @phpstan-type Fragment array{nav: string, bottom: string, styles: string, hidden: list<string>}
 */
class PreviewFragment
{
    /**
     * @param RequestInterface $request
     * @param RenderedRequest $rendered
     * @param PreviewAddress $address
     * @param MenuSwitchInterface $config
     * @param KeptDraftMenuInterface $kept
     * @param PreviewRender $render
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly RenderedRequest $rendered,
        private readonly PreviewAddress $address,
        private readonly MenuSwitchInterface $config,
        private readonly KeptDraftMenuInterface $kept,
        private readonly PreviewRender $render
    ) {
    }

    /**
     * Whether the address is one a screen of this installation signed for the store view being answered
     *
     * @return bool
     */
    public function isAddressed(): bool
    {
        return $this->address->askedOf($this->request, $this->rendered->storeId()) !== null;
    }

    /**
     * Get the menu alone, for the kept draft the request names
     *
     * @return Fragment|null Null when the address is not signed, carries no token, or carries one no longer live
     * @throws NoSuchEntityException When the menu the address names went away after the address was written
     * @throws \JsonException When a text of the draft cannot be encoded
     */
    public function answer(): ?array
    {
        $storeId = $this->rendered->storeId();
        $asked = $this->address->askedOf($this->request, $storeId);
        $token = $this->address->draftOf($this->request);
        if ($asked === null || $token === null) {
            return null;
        }
        [$menuId, , $visit] = $asked;
        $menu = $this->kept->editedMenuOf($token, $menuId, $storeId);
        if ($menu === null) {
            return null;
        }
        if (!$this->config->isEnabled($storeId)) {
            return ['nav' => '', 'bottom' => '', 'styles' => '', 'hidden' => []];
        }

        return $this->render->fragmentOf($menu, $visit, $storeId);
    }
}
