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

/**
 * The page one printing of a menu is for: which menu it finds, which page it is, and where its submenus go
 *
 * A menu printed into a page knows the page from the request in progress; it finds the header's menu or the one a
 * block names, writing it first when it is live and not yet written for the store view, and leaves its submenus out
 * when they are asked for apart. The answer of that request knows the page from its address, which anyone can
 * write: it finds only a menu already written for the store view, so asking for it never writes or purges anything,
 * and it holds the submenus.
 */
interface PrintedPageInterface
{
    /**
     * Get the head of the menu printed
     *
     * @param string $menuCode The identifier of the menu; '' for the header's menu
     * @param int $storeId
     * @return WrittenHeadInterface|null Null when there is no such menu to print
     */
    public function head(string $menuCode, int $storeId): ?WrittenHeadInterface;

    /**
     * Get the visit of the page, for a menu whose display rules ask about the page
     *
     * @param int $storeId
     * @param int $customerGroupId
     * @return VisitInterface
     */
    public function visit(int $storeId, int $customerGroupId): VisitInterface;

    /**
     * Get the address the page asks the menu's submenus from
     *
     * @param WrittenHeadInterface $head
     * @param string $printName The name the print's element ids carry; '' for none
     * @return string '' when the submenus are printed with the menu
     */
    public function submenusAddress(WrittenHeadInterface $head, string $printName): string;
}
