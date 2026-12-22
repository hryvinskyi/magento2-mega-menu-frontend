<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Click\ClickPolicy;
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use Magento\Framework\UrlInterface;

/** Only shared store settings and the bar's identity belong in a cached page. */
class ClickConfig
{
    /**
     * @param ClickPolicy $policy
     * @param UrlInterface $urls
     * @param JsonHexTag $json
     */
    public function __construct(
        private readonly ClickPolicy $policy,
        private readonly UrlInterface $urls,
        private readonly JsonHexTag $json
    ) {
    }

    /**
     * Separate cached copies when the public consent requirements change.
     *
     * @param int $storeId
     * @return string
     */
    public function cacheKey(int $storeId): string
    {
        return 'clicks=' . hash('sha256', (string)$this->json->serialize($this->policy->browser($storeId)));
    }

    /**
     * Provide the public collector configuration for a live navigation.
     *
     * @param WrittenHeadInterface $head
     * @return array<string,string>
     */
    public function attributes(WrittenHeadInterface $head): array
    {
        $guards = $this->policy->browser($head->getStoreId());
        if ($guards === null) {
            return [];
        }

        return ['data-mm-click' => (string)$this->json->serialize([
            'menu' => $head->getMenuId(),
            'store' => $head->getStoreId(),
            'bar' => $head->getBarHash(),
            'url' => $this->urls->getUrl('mega_menu/click/index', ['_nosid' => true]),
            'guards' => $guards,
        ])];
    }
}
