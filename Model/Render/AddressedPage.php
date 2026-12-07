<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\VisitFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuProviderInterface;
use Magento\Framework\App\RequestInterface;

/**
 * The page that asked for a menu's submenus, as the address of the request names it
 *
 * The menu is found only when it is already written for the store view: a page that printed the address was printed
 * from it, and an address anyone writes for a store view where the menu was never written is not found, so asking
 * for it never writes a menu or purges a page. The answer holds the submenus. A page named in a form no page writes
 * is taken for no page at all: the answer is then the one every page of a menu without rules about the page gets.
 * Declared not shared, so that each answer reads the request in progress.
 */
class AddressedPage implements PrintedPageInterface
{
    /**
     * @param WrittenMenuProviderInterface $provider
     * @param RequestInterface $request
     * @param SubmenusAddress $address
     * @param VisitFactoryInterface $visits
     */
    public function __construct(
        private readonly WrittenMenuProviderInterface $provider,
        private readonly RequestInterface $request,
        private readonly SubmenusAddress $address,
        private readonly VisitFactoryInterface $visits
    ) {
    }

    /**
     * @inheritDoc
     */
    public function head(string $menuCode, int $storeId): ?WrittenHeadInterface
    {
        return $this->provider->writtenHeadOfCode($menuCode, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function visit(int $storeId, int $customerGroupId): VisitInterface
    {
        $page = $this->address->pageOf($this->request);

        return $page === null
            ? $this->visits->forNoPage($storeId, $customerGroupId)
            : $this->visits->forPage($storeId, $customerGroupId, ...$page);
    }

    /**
     * @inheritDoc
     */
    public function submenusAddress(WrittenHeadInterface $head, string $printName): string
    {
        return '';
    }
}
