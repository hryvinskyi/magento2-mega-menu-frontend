/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import { TAB } from '../adapters/dom-parts.ts';
import { showTab } from '../adapters/dom-tabs.ts';
import { tabCategory } from './rules.ts';

const CATEGORY_TAB = `.mm__tabs a${TAB}`;

export function selectedCategory(item: Element | null | undefined): number | undefined {
    const selected = item?.querySelector(`${CATEGORY_TAB}[aria-selected="true"]`);
    return tabCategory(selected?.getAttribute('data-mm-target') ?? null);
}

/** Let the menu update both the tab and its panel without taking focus from the editor. */
export function selectTab(nav: HTMLElement, tab: Element): void {
    if (tab.getAttribute('aria-selected') !== 'true') {
        showTab(nav, tab.id, false);
    }
}

export function selectCategory(nav: HTMLElement, item: Element, category: number): void {
    const tab = Array.from(item.querySelectorAll(CATEGORY_TAB))
        .find((candidate) => candidate.getAttribute('data-mm-target') === `c${category}`);
    if (tab) {
        selectTab(nav, tab);
    }
}

export function clickedTab(nav: HTMLElement, clicked: Element): boolean {
    const tab = clicked.closest(CATEGORY_TAB);
    if (!tab) {
        return false;
    }
    selectTab(nav, tab);
    return true;
}
