<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Suggestion\SearchSwitchInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Click\ClickPolicy;
use Hryvinskyi\ThemeAssets\Api\AssetRendererInterface;
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use Magento\Framework\UrlInterface;

/**
 * The tag of the script that counts a search on the page of its results
 *
 * The page is cached for everybody, so the tag holds only what is the same for every visitor: the store view, the
 * address and the consent the script must ask the visitor's browser for.
 */
class SearchScriptTag
{
    private const SCRIPT = 'Hryvinskyi_MegaMenuFrontend::js/search.js';

    /**
     * @param AssetRendererInterface $renderer
     * @param SearchSwitchInterface $switch
     * @param ClickPolicy $policy
     * @param UrlInterface $urls
     * @param JsonHexTag $json
     */
    public function __construct(
        private readonly AssetRendererInterface $renderer,
        private readonly SearchSwitchInterface $switch,
        private readonly ClickPolicy $policy,
        private readonly UrlInterface $urls,
        private readonly JsonHexTag $json
    ) {
    }

    /**
     * Get the tag for a store view
     *
     * @param int $storeId
     * @return string '' while the store view counts no searches
     */
    public function tag(int $storeId): string
    {
        if (!$this->switch->isOn($storeId)) {
            return '';
        }

        return $this->renderer->renderScript(
            self::SCRIPT,
            AssetRendererInterface::RENDER_EXTERNAL,
            AssetRendererInterface::LOAD_DEFER,
            AssetRendererInterface::PRELOAD_DISABLED,
            [],
            ['attributes' => ['data-mm-search' => (string)$this->json->serialize([
                'store' => $storeId,
                'url' => $this->urls->getUrl('mega_menu/search/index', ['_nosid' => true]),
                'guards' => $this->policy->guards($storeId),
            ])]]
        );
    }
}
