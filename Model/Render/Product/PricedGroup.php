<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\Product;

/**
 * The customer group a price is being printed for
 *
 * A menu may be printed for another group than the visitor's own, as a preview is. Part of a price follows the
 * product, which carries the group, and part of it asks the customer session, as catalogue price rules do; while a
 * price is printed the session's answer is the group given here. Nothing is stored in the session, and nothing but the
 * print of a price is answered so.
 */
class PricedGroup
{
    /**
     * @var int|null
     */
    private ?int $current = null;

    /**
     * Print a price for a customer group
     *
     * @param int $customerGroupId
     * @param callable(): string $print
     * @return string What was printed
     */
    public function during(int $customerGroupId, callable $print): string
    {
        $before = $this->current;
        $this->current = $customerGroupId;
        try {
            return $print();
        } finally {
            $this->current = $before;
        }
    }

    /**
     * Get the group a price is being printed for, or null while none is
     *
     * @return int|null
     */
    public function current(): ?int
    {
        return $this->current;
    }
}
