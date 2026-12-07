/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Submenus kept for the next pages of a browser tab. A stored copy serves for five minutes, and only under the key
 * it was received with. The server makes that key from the store view, what the page cache varies its copies by
 * (the customer group, the currency), the variant of the visit and the bar the page printed: a copy received for
 * one of those is never shown for another. What stands inside the submenus is not in the key, so a change inside a
 * submenu can still be shown from a stored copy until that copy is too old to serve.
 */

/** How long, in milliseconds, received submenus serve the next pages. */
export const REUSE_FOR = 300_000;

/** The stored form of submenus received under `key` at the instant `at` (milliseconds). */
export const storedValue = (key: string, at: number, html: string): string => JSON.stringify({ key, at, html });

/** The HTML of a stored copy still valid for `key` at the instant `now`; null for anything else. */
export function readStored(raw: string | null, key: string, now: number): string | null {
    let stored: unknown;
    try {
        stored = JSON.parse(raw ?? '');
    } catch {
        // What the store holds may be anything another script or an older version put there: it is no copy.
        return null;
    }
    if (typeof stored !== 'object' || stored === null) {
        return null;
    }
    const { key: storedKey, at, html } = stored as Record<string, unknown>;
    const fresh = typeof at === 'number' && now >= at && now - at < REUSE_FOR;
    return storedKey === key && fresh && typeof html === 'string' ? html : null;
}
