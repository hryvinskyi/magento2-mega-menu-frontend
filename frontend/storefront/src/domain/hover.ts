/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 *
 * When a pointer resting on an item opens or closes a submenu, whether the item stands in the bar or in a submenu.
 * The submenu of an item opens once the pointer has rested on it for the hover delay, so a pointer that only crosses
 * the bar opens nothing; when another submenu is open in its place the wait is shorter, because the visitor is
 * already moving through the menu; leaving the menu, or a submenu for the one that holds it, closes what was left only
 * after a while, so a pointer that slips out for a moment finds it still open.
 */
import type { OpenSubmenus } from './open-submenus.ts';

/** The wait, in milliseconds, before the submenu under the pointer replaces the one that is open. */
export const SWITCH_AFTER = 70;

/** The wait, in milliseconds, before a submenu closes once the pointer has left it. */
export const CLOSE_AFTER = 320;

/** What the pointer's move asks for: nothing pending, or the open submenus to become `open` after `after` ms. */
export type HoverPlan = null | { readonly after: number; readonly open: OpenSubmenus };

/** Whether `path` begins with every submenu of `start`. */
const begins = (path: OpenSubmenus, start: OpenSubmenus): boolean =>
    start.every((submenu, index) => path[index] === submenu);

/**
 * The plan when the pointer reaches an item while `open` are the open submenus: `target` is the submenus that hold
 * the item, outermost first, and its own when it has one; undefined for a place of the menu that is no item.
 */
export function pointerReached(
    target: OpenSubmenus | undefined,
    open: OpenSubmenus,
    hoverDelay: number,
): HoverPlan {
    if (target === undefined || (target.length === open.length && begins(target, open))) {
        return null;
    }
    if (begins(target, open)) {
        return { after: hoverDelay, open: target };
    }
    return { after: target.length > 0 && begins(open, target) ? CLOSE_AFTER : SWITCH_AFTER, open: target };
}

/** The plan when the pointer leaves the menu while `open` are the open submenus. */
export const pointerLeft = (open: OpenSubmenus): HoverPlan => (open.length === 0 ? null : { after: CLOSE_AFTER, open: [] });
