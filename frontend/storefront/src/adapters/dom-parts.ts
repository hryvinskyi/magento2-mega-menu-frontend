/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * How the parts of the server-written menu are found in its `nav`. A submenu is named by its panel's id, which its
 * control names in `aria-controls`.
 */

/** The control of a submenu that stands beside its item's link. */
export const TOGGLE = '.mm__toggle';

/** The control of a submenu: the button beside an item's link, or the item's title when submenus open on click. */
export const CONTROL = `${TOGGLE},.mm__link--toggle`;

/** An item of the bar itself, not of a submenu. */
export const BAR_ITEM = '.mm__bar > .mm__item';

/** An item of the bar or of a submenu's list. */
export const ITEM = '.mm__item';

export const TAB = '[role="tab"]';

/**
 * A button that opens and closes a menu's drawer from elsewhere in the page, such as the bottom bar's Menu; it names
 * the list of its menu in `aria-controls`, as the menu's own burger does, which is found by its class.
 */
export const DRAWER_TOGGLE = '[data-mm-drawer-toggle]';

/** The element with `id`, when it is part of the menu. */
export function partById(nav: HTMLElement, id: string): HTMLElement | null {
    const found = nav.ownerDocument.getElementById(id);
    return found !== null && nav.contains(found) ? found : null;
}

/** The submenu an item's own control opens; null for an item without one. */
export function submenuOfItem(item: Element): string | null {
    const control = Array.from(item.children).find((child) => child.matches(CONTROL));
    return control?.getAttribute('aria-controls') ?? null;
}

/** The submenus that hold `element`, outermost first. */
export function holdersOf(element: Element, nav: HTMLElement): string[] {
    const holders: string[] = [];
    for (let panel = element.parentElement?.closest('[data-mm-panel]'); panel && nav.contains(panel);
        panel = panel.parentElement?.closest('[data-mm-panel]')) {
        holders.unshift(panel.id);
    }
    return holders;
}

/** The submenu of the bar item that is focused, or hovered when submenus open on hover, as the page stands. */
export function openAtStart(nav: HTMLElement, hovers: boolean): string | null {
    const item = Array.from(nav.querySelectorAll(BAR_ITEM))
        .find((candidate) => candidate.matches(':focus-within') || (hovers && candidate.matches(':hover')));
    return item === undefined ? null : submenuOfItem(item);
}
