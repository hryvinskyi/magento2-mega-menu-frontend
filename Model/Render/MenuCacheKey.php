<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VariantInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuScriptInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ScriptAdaptersInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;

/**
 * The key a printed menu is cached under
 *
 * It holds everything the markup depends on and nothing else, so every visit shown the same menu shares one copy:
 * the menu, the store view, the revision of the written menu (which changes with whatever the menu prints, its
 * Design included), the variant of the visit, the theme, how the submenus reach the page, each setting of the
 * store view that changes the markup, and the suffix of the print's element ids, so that a second print of a menu
 * on a page never takes the ids of the first from the cache. The visitor's vary string is in it when a kind of
 * block of the menu prints something that depends on who is looking, and when the submenus are asked for apart,
 * since the print then holds the key a browser keeps them under, made with the vary string: it is the value the
 * page cache varies pages by, so it holds the customer group, the currency and whatever else changes a price, and
 * naming fewer of them would serve one visitor's price, or one visitor's key, to another. The CMS blocks the menu is
 * printed inside are in it as well, since a menu prints none of them again.
 */
class MenuCacheKey
{
    private const PREFIX = 'hryvinskyi_mega_menu';

    /**
     * @param MenuScriptInterface $config
     * @param ScriptAdaptersInterface $adapters
     * @param ThemeFamiliesInterface $families
     * @param BlockRenderers $renderers
     * @param PictureLoading $pictures
     * @param PrintedCmsBlocks $printed
     */
    public function __construct(
        private readonly MenuScriptInterface $config,
        private readonly ScriptAdaptersInterface $adapters,
        private readonly ThemeFamiliesInterface $families,
        private readonly BlockRenderers $renderers,
        private readonly PictureLoading $pictures,
        private readonly PrintedCmsBlocks $printed
    ) {
    }

    /**
     * Get the parts of the key of a menu printed for a variant
     *
     * @param WrittenHeadInterface $head
     * @param VariantInterface $variant
     * @param string $theme The theme the page is rendered with
     * @param string $varyString The vary string of the visitor's HTTP context
     * @param string $idSuffix The suffix of the print's element ids; '' for none
     * @param bool $submenusApart Whether the page asks for the submenus apart from the print
     * @return list<string>
     */
    public function of(
        WrittenHeadInterface $head,
        VariantInterface $variant,
        string $theme,
        string $varyString,
        string $idSuffix,
        bool $submenusApart
    ): array {
        $storeId = $head->getStoreId();
        $varies = $submenusApart || $this->renderers->varyByCustomer($head->getBlockKinds());

        return [
            self::PREFIX,
            'menu=' . $head->getMenuId(),
            'store=' . $storeId,
            'revision=' . $head->getRevision(),
            'variant=' . $variant->getKey(),
            'theme=' . $theme,
            'submenus=' . ($submenusApart ? MenuDesignInterface::SUBMENUS_NEEDED : MenuDesignInterface::SUBMENUS_PAGE),
            'pictures=' . $this->pictures->choiceOf($head),
            'adapter=' . ($this->adapters->ofStore($storeId)?->getCode() ?? ''),
            'hover=' . $this->config->getHoverDelay($storeId),
            'bar=' . ($this->families->ofStore($storeId)?->getBarFrom() ?? ''),
            'vary=' . ($varies ? $varyString : ''),
            'ids=' . $idSuffix,
            'inside=' . implode(',', $this->printed->names()),
        ];
    }
}
