/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The number that stands on the bag, read from the shop's private cart data, which other scripts write. */

/**
 * How much a cart holds, as it is shown on the bag; '' for an empty cart and for data in any other form. The shop
 * says it as a number or as the same number in text, and a product sold by weight may count for a part.
 */
export function cartCount(cart: unknown): string {
    const held = typeof cart === 'object' && cart !== null && 'summary_count' in cart ? cart.summary_count : null;
    const count = typeof held === 'string' ? Number(held) : held;
    return typeof count === 'number' && Number.isFinite(count) && count > 0 ? String(count) : '';
}
