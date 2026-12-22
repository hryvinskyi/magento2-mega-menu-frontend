<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\BottomBar;

use Hryvinskyi\MegaMenuFrontend\Api\BottomBarLinkInterface;
use Magento\Framework\UrlInterface;

/**
 * A link of the bottom bar that leads to a page of the store view, configured by a virtual type's arguments
 */
class RouteLink implements BottomBarLinkInterface
{
    /**
     * @param UrlInterface $urls
     * @param string $code
     * @param string $label The link's text, a phrase to translate
     * @param string $icon
     * @param string $route The page's route path, such as `checkout/cart`; '' for the store view's base address
     * @param bool $opensSearch Whether it opens the search field of a page that has one
     * @param bool $showsCartCount Whether it shows how many items the visitor's cart holds
     */
    public function __construct(
        private readonly UrlInterface $urls,
        private readonly string $code,
        private readonly string $label,
        private readonly string $icon,
        private readonly string $route,
        private readonly bool $opensSearch = false,
        private readonly bool $showsCartCount = false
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
        return $this->urls->getUrl($this->route, ['_scope' => $storeId, '_nosid' => true]);
    }

    /**
     * @inheritDoc
     */
    public function opensDrawer(): bool
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    public function opensSearch(): bool
    {
        return $this->opensSearch;
    }

    /**
     * @inheritDoc
     */
    public function showsCartCount(): bool
    {
        return $this->showsCartCount;
    }
}
