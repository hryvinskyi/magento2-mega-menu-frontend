/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 *
 * Which submenus are open, and what a control does to them, in each way the menu is shown. A submenu is named by
 * the id of its panel. On the bar, and in a drawer whose submenus slide to their own screen, the open submenus are
 * one chain from the bar inwards: opening a submenu closes every one that does not hold it, and its last link is
 * the current screen. In a drawer whose submenus unfold in place, any of them may be unfolded at once.
 */
import type { PhoneBehaviour } from './config.ts';

/** How the menu is shown now: as a bar, or as a drawer with one of the two phone behaviours. */
export type Presentation = 'bar' | PhoneBehaviour;

export type OpenSubmenus = readonly string[];

/** Opens `submenu` as the innermost of `holders`, or closes it with everything inside it when it is open. */
function toggleInChain(open: OpenSubmenus, submenu: string, holders: readonly string[]): OpenSubmenus {
    const at = open.indexOf(submenu);
    return at === -1 ? [...holders, submenu] : open.slice(0, at);
}

/** Unfolds or folds `submenu` alone. */
const toggleInPlace = (open: OpenSubmenus, submenu: string): OpenSubmenus =>
    open.includes(submenu) ? open.filter((id) => id !== submenu) : [...open, submenu];

const TOGGLES: Readonly<Record<Presentation, typeof toggleInChain>> = Object.freeze({
    bar: toggleInChain,
    drill: toggleInChain,
    accordion: toggleInPlace,
});

/** The open submenus after the control of `submenu`, held by the submenus `holders` (outermost first), is used. */
export const toggle = (
    presentation: Presentation,
    open: OpenSubmenus,
    submenu: string,
    holders: readonly string[],
): OpenSubmenus => TOGGLES[presentation](open, submenu, holders);

/** The submenu shown as the current screen of the drawer, if the presentation has screens. */
export const currentScreen = (presentation: Presentation, open: OpenSubmenus): string | null =>
    presentation === 'drill' ? (open.at(-1) ?? null) : null;

/** The open submenus after going back from the screen of `submenu`: it closes, with every screen after it. */
export function backFrom(open: OpenSubmenus, submenu: string): OpenSubmenus {
    const at = open.indexOf(submenu);
    return at === -1 ? open : open.slice(0, at);
}
