/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the visitor does to the menu, read from the page's events and handed to the menu as intents. Listeners sit
 * on the `nav` and on its document, never on each item, and all of them are removed together.
 */
import type { MenuIntents } from '../application/menu.ts';
import { BAR_ITEM, CONTROL, holdersOf, submenuOfItem, TAB } from './dom-parts.ts';

/** The event another script dispatches on the `nav` to have the submenus asked for now. */
export const LOAD_EVENT = 'mm:load';

/** The event dispatched on the `nav` once submenus that arrived after the page are in their panels. */
export const LOADED_EVENT = 'mm:loaded';

const elementOf = (target: EventTarget | null): Element | null => (target instanceof Element ? target : null);

/** Starts listening; returns the function that removes every listener. */
export function listen(nav: HTMLElement, menu: MenuIntents): () => void {
    const document = nav.ownerDocument;
    const listening = new AbortController();
    const options = { signal: listening.signal };
    const inside = (target: EventTarget | null): boolean => {
        const element = elementOf(target);
        return element !== null && nav.contains(element);
    };

    /** Hands a tab of the menu to the menu: pointed at or focused (`key` null), or keyed. */
    function tab(target: EventTarget | null, key: string | null): boolean {
        const found = elementOf(target)?.closest(TAB);
        const list = found?.closest('[role="tablist"]');
        if (!found || !list || !nav.contains(list)) {
            return false;
        }
        const tabs = Array.from(list.querySelectorAll(TAB));
        return menu.tab(tabs.map((each) => each.id), tabs.indexOf(found), key);
    }

    nav.addEventListener('pointerover', (event) => {
        const item = elementOf(event.target)?.closest(BAR_ITEM);
        menu.pointerOver(item ? submenuOfItem(item) : undefined, event.pointerType === 'mouse');
        tab(event.target, null);
    }, options);
    nav.addEventListener('pointerleave', (event) => menu.pointerLeave(event.pointerType === 'mouse'), options);
    nav.addEventListener('click', (event) => {
        const target = elementOf(event.target);
        const control = target?.closest(CONTROL);
        const submenu = control?.getAttribute('aria-controls');
        if (control && submenu) {
            menu.control(submenu, holdersOf(control, nav));
            return;
        }
        const back = target?.closest('.mm__back')?.closest('[data-mm-panel]');
        if (back) {
            menu.back(back.id);
            return;
        }
        if (target?.closest('.mm__burger')) {
            menu.burger();
        }
    }, options);
    nav.addEventListener(LOAD_EVENT, () => menu.load(), options);
    document.addEventListener('click', (event) => {
        if (!inside(event.target)) {
            menu.outside();
        }
    }, options);
    document.addEventListener('focusin', (event) => {
        if (!inside(event.target)) {
            menu.outside();
            return;
        }
        menu.focusIn();
        tab(event.target, null);
    }, options);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            menu.escape(inside(document.activeElement));
            return;
        }
        if (tab(event.target, event.key)) {
            event.preventDefault();
        }
    }, options);

    return () => listening.abort();
}
