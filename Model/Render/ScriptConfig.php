<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuScriptInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Magento\Framework\Serialize\SerializerInterface;

/**
 * The config the menu's script reads from the page, as the JSON printed inside the menu
 *
 * `hoverDelay`, the store view's delay in milliseconds before a hovered item opens; `barFrom`, the width in pixels
 * from which the menu is a bar, left out when no theme family names one (the script then keeps its own default);
 * `submenus`, null when the submenus are printed with the menu, otherwise the address the script asks them from
 * (`url`) and the key it keeps them under (`key`). The serializer is one that escapes `<` and `>`, so nothing in
 * the config can close the script element it is printed in.
 */
class ScriptConfig
{
    /**
     * @param MenuScriptInterface $config
     * @param BarWidth $barWidth
     * @param SerializerInterface $serializer A serializer that escapes `<` and `>` in its JSON
     */
    public function __construct(
        private readonly MenuScriptInterface $config,
        private readonly BarWidth $barWidth,
        private readonly SerializerInterface $serializer
    ) {
    }

    /**
     * Get the config of a printed menu
     *
     * @param WrittenMenuInterface $menu
     * @param ThemeFamilyInterface|null $family The store view's theme family; null when it has none
     * @param string $submenusUrl The address of the submenus; '' when they are printed with the menu
     * @param string $submenusKey The key the script keeps the submenus under
     * @return string JSON
     */
    public function of(
        WrittenMenuInterface $menu,
        ?ThemeFamilyInterface $family,
        string $submenusUrl,
        string $submenusKey
    ): string {
        $config = ['hoverDelay' => $this->config->getHoverDelay($menu->getHead()->getStoreId())];
        $barFrom = $this->barWidth->of($menu->getDesign(), $family);
        if ($barFrom !== null) {
            $config['barFrom'] = $barFrom;
        }
        $config['submenus'] = $submenusUrl === '' ? null : ['url' => $submenusUrl, 'key' => $submenusKey];

        return (string)$this->serializer->serialize($config);
    }
}
