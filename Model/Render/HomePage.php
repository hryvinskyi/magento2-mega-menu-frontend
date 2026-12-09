<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Magento\Cms\Api\GetPageByIdentifierInterface;
use Magento\Cms\Helper\Page as CmsPages;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\ScopeInterface;

/**
 * The page a store view calls its home page
 *
 * It is the page the store view's own setting names, looked for in that store view: two store views of one shop each
 * have the page they were given, and a store view answers with none where the setting names nothing or names a page
 * the shop no longer shows there — taken down, or never given to that store view.
 *
 * The setting holds the page's identifier, and a shop holding two pages of that identifier writes the id of one of
 * them after a bar. The identifier alone is what the page is looked for by, which is the page the store view's own
 * visitors are shown: the same page, read the same way.
 */
class HomePage
{
    /**
     * What a shop writes between the identifier of a home page and the id telling two such pages apart
     */
    private const AND_ITS_ID = '|';

    /**
     * @param ScopeConfigInterface $config
     * @param GetPageByIdentifierInterface $pages
     */
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly GetPageByIdentifierInterface $pages
    ) {
    }

    /**
     * Get the page a store view calls its home page
     *
     * @param int $storeId
     * @return int|null Null when the store view names none, and when it names one the shop does not show there
     */
    public function idIn(int $storeId): ?int
    {
        $identifier = $this->namedIn($storeId);
        if ($identifier === '') {
            return null;
        }
        try {
            $id = $this->pages->execute($identifier, $storeId)->getId();
        } catch (NoSuchEntityException) {
            return null;
        }

        // The page answers with the value of its column, which a database gives as a text
        return $id === null ? null : (int)$id;
    }

    /**
     * The identifier of the page a store view's own setting names
     *
     * @param int $storeId
     * @return string '' when the setting names no page
     */
    private function namedIn(int $storeId): string
    {
        $named = $this->config->getValue(CmsPages::XML_PATH_HOME_PAGE, ScopeInterface::SCOPE_STORE, $storeId);
        if (!is_string($named)) {
            return '';
        }
        $id = strrpos($named, self::AND_ITS_ID);

        return $id === false ? $named : substr($named, 0, $id);
    }
}
