<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;

/**
 * The key under which a browser keeps the submenus it was answered with, printed in the page beside their address
 *
 * A short hash of the store view, the visitor's vary string, the variant's key and the bar's hash. A visitor whose
 * group or currency changes gets another key, so a copy kept for the old one is not reused; when the bar changes the
 * page is printed again, and a copy kept for the bar as it was, whose panels may no longer exist, is not put into
 * it. The submenus' own hash is left out on purpose: a change inside a submenu purges the cached answer and no page,
 * and a browser may then show a copy as old as the time it keeps one.
 */
class SubmenusKey
{
    private const ALGORITHM = 'sha256';
    private const LENGTH = 16;

    /**
     * Get the key of the submenus a page asks for
     *
     * @param WrittenHeadInterface $head
     * @param string $variantKey The key of the variant the visit is shown
     * @param string $varyString The vary string of the visitor's HTTP context
     * @return string
     */
    public function of(WrittenHeadInterface $head, string $variantKey, string $varyString): string
    {
        return substr(
            hash(self::ALGORITHM, implode("\n", [$head->getStoreId(), $varyString, $variantKey, $head->getBarHash()])),
            0,
            self::LENGTH
        );
    }
}
