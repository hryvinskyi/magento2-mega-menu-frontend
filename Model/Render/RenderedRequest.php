<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\PageTypesInterface;
use Magento\Cms\Api\Data\PageInterface;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Model\Context as CustomerContext;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\DesignInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * What the request a menu is printed in already knows, read without a query
 *
 * The customer group and whether the visitor has signed in come from the HTTP context, the value pages are already
 * varied by, so nothing private reaches a cached page; the CMS page is the one the request has loaded. Declared not
 * shared, so that each printing reads the request in progress.
 */
class RenderedRequest
{
    private const CATEGORY_PAGE = 'catalog_category_view';
    private const CATEGORY_PARAM = 'id';

    /**
     * @param RequestInterface $request
     * @param StoreManagerInterface $stores
     * @param HttpContext $httpContext
     * @param DesignInterface $design
     * @param PageTypesInterface $pageTypes
     * @param PageInterface $cmsPage The CMS page the request loaded, when it loaded one
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly StoreManagerInterface $stores,
        private readonly HttpContext $httpContext,
        private readonly DesignInterface $design,
        private readonly PageTypesInterface $pageTypes,
        private readonly PageInterface $cmsPage
    ) {
    }

    /**
     * Get the store view the page is rendered for
     *
     * @return int
     */
    public function storeId(): int
    {
        return (int)$this->stores->getStore()->getId();
    }

    /**
     * Get the customer group of the visitor, as the HTTP context holds it
     *
     * @return int
     */
    public function customerGroupId(): int
    {
        $group = $this->httpContext->getValue(CustomerContext::CONTEXT_GROUP);

        return is_numeric($group) ? (int)$group : GroupInterface::NOT_LOGGED_IN_ID;
    }

    /**
     * Whether the visitor has signed in, as the HTTP context holds it
     *
     * @return bool
     */
    public function isSignedIn(): bool
    {
        return (bool)$this->httpContext->getValue(CustomerContext::CONTEXT_AUTH);
    }

    /**
     * Get the value the page cache varies pages by for the visitor
     *
     * @return string
     */
    public function varyString(): string
    {
        return (string)$this->httpContext->getVaryString();
    }

    /**
     * Get the theme the page is rendered with
     *
     * @return string
     */
    public function theme(): string
    {
        return (string)$this->design->getDesignTheme()->getCode();
    }

    /**
     * Get the type of the page
     *
     * @return string A page type's code; '' when it is none of them
     */
    public function pageType(): string
    {
        return $this->pageTypes->ofAction($this->fullActionName());
    }

    /**
     * Get the category whose page is viewed
     *
     * @return int|null Null on any other page
     */
    public function categoryId(): ?int
    {
        if ($this->fullActionName() !== self::CATEGORY_PAGE) {
            return null;
        }
        $id = $this->request->getParam(self::CATEGORY_PARAM);

        return is_numeric($id) ? (int)$id : null;
    }

    /**
     * Get the identifier of the CMS page the request loaded
     *
     * @return string|null Null when it loaded none
     */
    public function cmsPage(): ?string
    {
        $identifier = $this->cmsPage->getId() === null ? null : $this->cmsPage->getIdentifier();

        return is_string($identifier) && $identifier !== '' ? $identifier : null;
    }

    /**
     * The full action name of the request, such as `catalog_category_view`
     *
     * @return string
     */
    private function fullActionName(): string
    {
        return $this->request instanceof HttpRequest ? (string)$this->request->getFullActionName() : '';
    }
}
