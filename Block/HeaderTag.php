<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Block;

use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Context;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Prints nothing and gives every page of a store view the store view's header tag
 *
 * It is on every page whether or not a menu is in the header or the module is on, so that a first publish, a
 * change of place and switching the module on purge the pages cached without a menu.
 */
class HeaderTag extends AbstractBlock implements IdentityInterface
{
    /**
     * @param Context $context
     * @param MenuCacheTagsInterface $tags
     * @param StoreManagerInterface $stores
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly MenuCacheTagsInterface $tags,
        private readonly StoreManagerInterface $stores,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Get the store view's header tag
     *
     * @return list<string>
     */
    public function getIdentities(): array
    {
        return [$this->tags->ofHeader((int)$this->stores->getStore()->getId())];
    }
}
