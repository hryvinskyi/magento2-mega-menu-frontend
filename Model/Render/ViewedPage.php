<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\VisitFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuProviderInterface;

/**
 * The page being viewed, for a menu printed into it
 *
 * The page is the one the request in progress renders. The menu is the header's, or the one a block names; one that
 * is live and not yet written for the store view is written first. Its submenus are left out when they are
 * delivered when first needed, and the address it asks them from names the page only when a display rule of the
 * menu asks about the page. Declared not shared, so that each printing reads the request in progress.
 */
class ViewedPage implements PrintedPageInterface
{
    /**
     * @param WrittenMenuProviderInterface $provider
     * @param RenderedRequest $request
     * @param VisitFactoryInterface $visits
     * @param SubmenuDelivery $delivery
     * @param SubmenusAddress $address
     */
    public function __construct(
        private readonly WrittenMenuProviderInterface $provider,
        private readonly RenderedRequest $request,
        private readonly VisitFactoryInterface $visits,
        private readonly SubmenuDelivery $delivery,
        private readonly SubmenusAddress $address
    ) {
    }

    /**
     * @inheritDoc
     */
    public function head(string $menuCode, int $storeId): ?WrittenHeadInterface
    {
        return $menuCode === ''
            ? $this->provider->headOfHeader($storeId)
            : $this->provider->headOfCode($menuCode, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function visit(int $storeId, int $customerGroupId): VisitInterface
    {
        return $this->visits->forPage(
            $storeId,
            $customerGroupId,
            $this->request->pageType(),
            $this->request->categoryId(),
            $this->request->cmsPage()
        );
    }

    /**
     * @inheritDoc
     */
    public function submenusAddress(WrittenHeadInterface $head, string $printName): string
    {
        if ($this->delivery->of($head) !== MenuDesignInterface::SUBMENUS_NEEDED) {
            return '';
        }
        if (!$head->hasPageRules()) {
            return $this->address->urlOf($head->getCode(), $printName, '', null, null);
        }

        return $this->address->urlOf(
            $head->getCode(),
            $printName,
            $this->request->pageType(),
            $this->request->categoryId(),
            $this->request->cmsPage()
        );
    }
}
