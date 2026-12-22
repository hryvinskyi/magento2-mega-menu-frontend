/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The menu the server printed, read as the entries the breadcrumbs' trail is taken from.
 *
 * An entry is a list item of the menu: an item of the bar or of a dropdown, a link of a block, a tab. Its own link is
 * the link that is a direct child of it, or, when its title is the control of its submenu, the "All …" link at the head
 * of its panel; it counts only when it names a category in `data-mm-target` (`c<id>`). Links that belong to no entry of
 * their own (another "All …", a banner) are not read. The entry around an entry is the nearest list item that holds it, and for an entry inside a tab's panel,
 * the tab that panel belongs to.
 */
import { THEME_DRAWER } from '../requirejs/theme-drawer.ts';
import { partById } from '../adapters/dom-parts.ts';
import type { MenuEntry, MenuLink } from './trail.ts';

/** The own link of an entry that leads to a category. */
const CATEGORY_LINK = ':scope > a[href][data-mm-target^="c"]';

/** The title of an entry that opens its submenu, and the link such an entry has at the head of its panel. */
const CONTROL_TITLE = ':scope > .mm__link--toggle';
const HEAD_LINK = `${CONTROL_TITLE} ~ .mm__panel > .mm__head > a[href][data-mm-target^="c"]`;

/** What a link holds beside its name: its badge, its count, a text for screen readers only. */
const NOT_THE_NAME = '.mm__badge,.mm__count,.mm__sr';

/** The menu of this module in the theme's header, which the platform's own breadcrumbs used to read; null without one. */
export function headerMenu(document: Document): HTMLElement | null {
    return document.querySelector<HTMLElement>(`${THEME_DRAWER} nav[data-mm]`);
}

/** Whether some submenu of the menu is printed empty, still to be filled after the page. */
export function hasSubmenusToCome(nav: HTMLElement): boolean {
    return nav.querySelector('[data-mm-panel][data-mm-empty]') !== null;
}

/** The text of a node a visitor reads as a name: its text without what `NOT_THE_NAME` matches. */
function nameText(node: Node): string {
    if (node.nodeType === node.TEXT_NODE) {
        return node.textContent ?? '';
    }
    if (node instanceof Element && node.matches(NOT_THE_NAME)) {
        return '';
    }
    return Array.from(node.childNodes, nameText).join('');
}

function linkOf(entry: Element): MenuLink | null {
    const anchor = entry.querySelector<HTMLAnchorElement>(`${CATEGORY_LINK},${HEAD_LINK}`);
    const named = entry.querySelector(CONTROL_TITLE) ?? anchor;
    return anchor === null || named === null
        ? null
        : { address: anchor.href, title: nameText(named).replace(/\s+/g, ' ').trim() };
}

/** The element of the entry around `entry`, inside `nav`; null for an entry of the bar. */
function enclosing(entry: Element, nav: HTMLElement): Element | null {
    for (let element = entry.parentElement; element !== null && element !== nav; element = element.parentElement) {
        if (element.tagName === 'LI') {
            return element;
        }
        if (element.getAttribute('role') === 'tabpanel') {
            return partById(nav, element.getAttribute('aria-labelledby') ?? '')?.closest('li') ?? null;
        }
    }
    return null;
}

/** Every entry of the menu whose own link leads to a category, in the page's order. */
export function readMenu(nav: HTMLElement): readonly MenuEntry[] {
    const read = new Map<Element, MenuEntry>();
    const entryOf = (element: Element): MenuEntry => {
        const known = read.get(element);
        if (known !== undefined) {
            return known;
        }
        const around = enclosing(element, nav);
        const entry: MenuEntry = { link: linkOf(element), within: around === null ? null : entryOf(around) };
        read.set(element, entry);
        return entry;
    };
    return Array.from(nav.querySelectorAll('li'))
        .filter((item) => linkOf(item) !== null)
        .map(entryOf);
}
