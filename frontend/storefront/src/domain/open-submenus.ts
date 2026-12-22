/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 *
 * Which submenus are open, and what a control does to them, in each way the menu is shown. A submenu is named by
 * the id of its panel. However the menu is shown, the open submenus are one chain from the bar inwards: opening a
 * submenu closes every one that does not hold it. In a drawer whose submenus slide to their own screen, the last
 * link of the chain is the current screen.
 */
import type { PhoneBehaviour } from './config.ts';

/** How the menu is shown now: as a bar, or as a drawer with one of the two phone behaviours. */
export type Presentation = 'bar' | PhoneBehaviour;

export type OpenSubmenus = readonly string[];

/**
 * The open submenus after the control of `submenu`, held by the submenus `holders` (outermost first), is used: it
 * opens as the innermost of them, or closes with everything inside it when it is open.
 */
export function toggle(open: OpenSubmenus, submenu: string, holders: readonly string[]): OpenSubmenus {
    const at = open.indexOf(submenu);
    return at === -1 ? [...holders, submenu] : open.slice(0, at);
}

/** The submenu shown as the current screen of the drawer, if the presentation has screens. */
export const currentScreen = (presentation: Presentation, open: OpenSubmenus): string | null =>
    presentation === 'drill' ? (open.at(-1) ?? null) : null;

/** The open submenus after going back from the screen of `submenu`: it closes, with every screen after it. */
export function backFrom(open: OpenSubmenus, submenu: string): OpenSubmenus {
    const at = open.indexOf(submenu);
    return at === -1 ? open : open.slice(0, at);
}
