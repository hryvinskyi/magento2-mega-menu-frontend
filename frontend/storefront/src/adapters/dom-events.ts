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
import { CONTROL, holdersOf, ITEM, submenuOfItem, TAB } from './dom-parts.ts';
import { elementOf, isPlain } from './dom-targets.ts';

/** The event another script dispatches on the `nav` to have the submenus asked for now. */
export const LOAD_EVENT = 'mm:load';

/** The event dispatched on the `nav` once submenus that arrived after the page are in their panels. */
export const LOADED_EVENT = 'mm:loaded';

/** The event dispatched on the `nav` once the menu has turned into a bar, its `detail` true, or into a drawer, false. */
export const SCREEN_EVENT = 'mm:screen';

/** Starts listening; returns the function that removes every listener. */
export function listen(nav: HTMLElement, menu: MenuIntents, drawerHoldsFocus: () => boolean): () => void {
    const document = nav.ownerDocument;
    const listening = new AbortController();
    const options = { signal: listening.signal };
    const inside = (target: EventTarget | null): boolean => {
        const element = elementOf(target);
        return element !== null && nav.contains(element);
    };

    /** The submenus that hold an item or a part of the menu, outermost first, and the item's own. */
    const pathOf = (item: Element): string[] => {
        const path = holdersOf(item, nav);
        const own = submenuOfItem(item);
        return own === null ? path : [...path, own];
    };

    /** Whether the pointer is on the shade an open panel casts below the menu: the menu draws it, past its own box. */
    const onShade = (event: MouseEvent): boolean =>
        event.target === nav && event.clientY > nav.getBoundingClientRect().bottom;

    /** Hands a tab of the menu to the menu: clicked or focused (`key` null), or keyed. */
    function tab(target: EventTarget | null, key: string | null): boolean {
        const found = elementOf(target)?.closest(TAB);
        const list = found?.closest('[role="tablist"]');
        if (!found || !list || !nav.contains(list)) {
            return false;
        }
        const tabs = Array.from(list.querySelectorAll(TAB));
        return menu.tab(tabs.map((each) => each.id), tabs.indexOf(found), key);
    }

    const followsPointer = (event: PointerEvent): boolean =>
        event.pointerType === 'mouse' && !nav.hasAttribute('data-mm-edit');
    nav.addEventListener('pointerover', (event) => {
        if (onShade(event)) {
            menu.pointerLeave(followsPointer(event));
            return;
        }
        const item = elementOf(event.target)?.closest(ITEM);
        menu.pointerOver(item ? pathOf(item) : undefined, followsPointer(event));
        const pointed = elementOf(event.target)?.closest(TAB);
        if (pointed) {
            menu.tabPointed(pointed.id, followsPointer(event));
        }
    }, options);
    nav.addEventListener('pointerleave', (event) => menu.pointerLeave(followsPointer(event)), options);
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
        if (onShade(event) && !nav.hasAttribute('data-mm-edit')) {
            menu.outside();
            return;
        }
        if (isPlain(event) && tab(event.target, null)) {
            event.preventDefault();
        }
    }, options);
    nav.addEventListener('mm:reveal', (event) => {
        if (!(event instanceof CustomEvent)) {
            return;
        }
        const part: unknown = event.detail;
        if (part === null) {
            menu.reveal([]);
            return;
        }
        if (part instanceof Element && nav.contains(part)) {
            menu.reveal(pathOf(part));
        }
    }, options);
    nav.addEventListener('mm:drawer', (event) => {
        if (event instanceof CustomEvent && typeof event.detail === 'boolean') {
            menu.setDrawer(event.detail);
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
            menu.escape(drawerHoldsFocus() || inside(document.activeElement));
            return;
        }
        if (tab(event.target, event.key)) {
            event.preventDefault();
        }
    }, options);

    return () => listening.abort();
}
