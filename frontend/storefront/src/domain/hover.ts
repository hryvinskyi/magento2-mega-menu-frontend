/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 *
 * When a pointer resting on the bar opens or closes a submenu. The submenu of an item opens once the pointer has
 * rested on it for the hover delay, so a pointer that only crosses the bar opens nothing; when another submenu is
 * open the wait is shorter, because the visitor is already moving through the menu; leaving the menu closes the
 * open submenu only after a while, so a pointer that slips out for a moment finds it still open.
 */

/** The wait, in milliseconds, before the submenu under the pointer replaces the one that is open. */
export const SWITCH_AFTER = 70;

/** The wait, in milliseconds, before a submenu closes once the pointer has left the menu. */
export const CLOSE_AFTER = 320;

/** What the pointer's move asks for: nothing pending, or the bar's open submenu to become `open` after `after` ms. */
export type HoverPlan = null | { readonly after: number; readonly open: string | null };

/**
 * The plan when the pointer reaches `target` while `open` is the bar's open submenu: `target` is the submenu of
 * the item reached, null for an item without one, undefined for a place of the menu that is no item.
 */
export function pointerReached(
    target: string | null | undefined,
    open: string | null,
    hoverDelay: number,
): HoverPlan {
    if (target === undefined || target === open) {
        return null;
    }
    return { after: open === null ? hoverDelay : SWITCH_AFTER, open: target };
}

/** The plan when the pointer leaves the menu while `open` is the bar's open submenu. */
export const pointerLeft = (open: string | null): HoverPlan => (open === null ? null : { after: CLOSE_AFTER, open: null });
