<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuProviderInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The own stylesheet of the menu the address of the request in progress names
 *
 * The menu comes from the address alone, and the store view from the request. It is the menu as it is written for
 * the store view, with every part a display rule hides from some visitors: a rule for an element a visitor is not
 * shown does nothing, and one stylesheet serves every visitor. Finding the menu writes no menu and purges no cache.
 * Declared not shared, so that each answer reads the request in progress.
 */
class StylesAnswer
{
    /**
     * @var bool
     */
    private bool $resolved = false;

    /**
     * @var string
     */
    private string $css = '';

    /**
     * @var list<string>
     */
    private array $tags = [];

    /**
     * @param RequestInterface $request
     * @param RenderedRequest $rendered
     * @param StylesAddress $address
     * @param MenuSwitchInterface $config
     * @param WrittenMenuProviderInterface $provider
     * @param MenuOwnStyles $styles
     * @param ThemeFamiliesInterface $families
     * @param MenuCacheTagsInterface $cacheTags
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly RenderedRequest $rendered,
        private readonly StylesAddress $address,
        private readonly MenuSwitchInterface $config,
        private readonly WrittenMenuProviderInterface $provider,
        private readonly MenuOwnStyles $styles,
        private readonly ThemeFamiliesInterface $families,
        private readonly MenuCacheTagsInterface $cacheTags
    ) {
    }

    /**
     * Whether the address names a menu written for the store view, with the module on there, that has own styles
     *
     * @return bool
     */
    public function isAnswered(): bool
    {
        return $this->css() !== '';
    }

    /**
     * Get the stylesheet
     *
     * @return string '' when the address names no menu that has one
     */
    public function css(): string
    {
        $this->resolve();

        return $this->css;
    }

    /**
     * Get the cache tags of the stylesheet
     *
     * @return list<string> Empty when there is none
     */
    public function tags(): array
    {
        $this->resolve();

        return $this->tags;
    }

    /**
     * Find the menu and its stylesheet, once
     *
     * @return void
     */
    private function resolve(): void
    {
        if ($this->resolved) {
            return;
        }
        $this->resolved = true;
        $code = $this->address->codeOf($this->request);
        $storeId = $this->rendered->storeId();
        if ($code === null || !$this->config->isEnabled($storeId)) {
            return;
        }
        $head = $this->provider->writtenHeadOfCode($code, $storeId);
        if ($head === null || $head->getStylesHash() === '') {
            return;
        }
        try {
            $menu = $this->provider->menuOf($head);
        } catch (NoSuchEntityException) {
            return;
        }
        $this->css = $this->styles->of($menu, $this->families->ofStore($storeId));
        $this->tags = $this->css === '' ? [] : [$this->cacheTags->ofStyles($head->getMenuId())];
    }
}
