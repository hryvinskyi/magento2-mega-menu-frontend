/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The tabs of a submenu: one is selected, and only its panel is shown. */
import { partById, TAB } from './dom-parts.ts';

/** Selects the tab with this id in its list, and puts the focus on it when asked to. */
export function showTab(nav: HTMLElement, id: string, focus: boolean): void {
    const tab = partById(nav, id);
    const list = tab?.closest('[role="tablist"]');
    if (!tab || !list) {
        return;
    }
    for (const each of Array.from(list.querySelectorAll<HTMLElement>(TAB))) {
        const selected = each === tab;
        each.setAttribute('aria-selected', String(selected));
        const panel = partById(nav, each.getAttribute('aria-controls') ?? '');
        if (panel !== null) {
            panel.hidden = !selected;
        }
    }
    if (focus) {
        tab.focus();
    }
}
