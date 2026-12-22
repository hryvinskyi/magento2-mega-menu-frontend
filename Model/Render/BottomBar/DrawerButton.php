<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\BottomBar;

use Hryvinskyi\MegaMenuFrontend\Api\BottomBarLinkInterface;

/**
 * The link of the bottom bar that opens and closes the menu's drawer, configured by a virtual type's arguments
 */
class DrawerButton implements BottomBarLinkInterface
{
    /**
     * @param string $code
     * @param string $label The button's text, a phrase to translate
     * @param string $icon
     */
    public function __construct(
        private readonly string $code,
        private readonly string $label,
        private readonly string $icon
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string)__($this->label);
    }

    /**
     * @inheritDoc
     */
    public function getIcon(): string
    {
        return $this->icon;
    }

    /**
     * @inheritDoc
     */
    public function getUrl(int $storeId): string
    {
        return '';
    }

    /**
     * @inheritDoc
     */
    public function opensDrawer(): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    public function opensSearch(): bool
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    public function showsCartCount(): bool
    {
        return false;
    }
}
