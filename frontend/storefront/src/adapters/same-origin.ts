/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import type { SubmenuAddress } from '../domain/config.ts';

/**
 * The submenus' address made absolute against the page, when it is of the page's own origin; null otherwise. The
 * answer is moved into the page as markup and the request carries the visitor's cookies, so no other origin is asked.
 */
export function ofPageOrigin(address: SubmenuAddress | null, page: string): SubmenuAddress | null {
    if (address === null) {
        return null;
    }
    try {
        const url = new URL(address.url, page);
        return url.origin === new URL(page).origin ? { url: url.href, key: address.key } : null;
    } catch {
        // An address that is no URL at all is asked from nowhere, as one of another origin is.
        return null;
    }
}
