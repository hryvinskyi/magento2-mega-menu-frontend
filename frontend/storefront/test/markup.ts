/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The markup the server writes for a menu that is a drawer, for the tests of what the scripts do to it, and the
 * events a visitor raises on it.
 */
import assert from 'node:assert/strict';

/** The panel of the menu's first item, Bags. */
export const BAGS = 'mm-main-menu-p-i_bags';

/** The head of the drawer: its title and the button that closes it. */
const DRAWER_HEAD = `<div class="mm__top"><span class="mm__top-title">Menu</span>
    <button type="button" class="mm__close" id="close"><span class="mm__sr">Close the menu</span></button></div>`;

/** The head of the screen of Bags, its way back first, and the first of its links. */
export const BAGS_PANEL = `<div class="mm__head"><div class="mm__level">
      <button type="button" class="mm__back"><span class="mm__sr">Back</span></button>
      <span class="mm__level-title">Bags</span>
      <button type="button" class="mm__close" id="close-bags"><span class="mm__sr">Close the menu</span></button></div>
      <a class="mm__all mm__all--self" href="/bags.html">All Bags</a></div>
    <div class="mm__links"><a class="mm__link" href="/bags/totes.html">Totes</a></div>`;

/** The menu as the server writes it: an item with a submenu, Bags, and one without, Sale. */
export function menuMarkup(options: { readonly burger?: boolean; readonly submenusUrl?: string } = {}): string {
    const { burger = true, submenusUrl } = options;
    const submenus = submenusUrl === undefined ? null : { url: submenusUrl, key: 'k1' };
    return `
      <nav class="mm" aria-label="Main" data-mm="main-menu" data-mm-trigger="hover" data-mm-mobile="drill">
        <script type="application/json" data-mm-config>${JSON.stringify({ hoverDelay: 150, barFrom: 900, submenus })}</script>
        ${burger ? '<button type="button" class="mm__burger" id="burger" aria-expanded="false" aria-controls="mm-main-menu-bar"></button>' : ''}
        ${DRAWER_HEAD}
        <ul class="mm__bar" id="mm-main-menu-bar">
          <li class="mm__item" id="bags"><a class="mm__link" href="/bags.html" id="bags-link">Bags</a>
            <button type="button" class="mm__toggle" id="bags-toggle" aria-expanded="false" aria-controls="${BAGS}"></button>
            <div class="mm__panel" id="${BAGS}" data-mm-panel${submenus === null ? '' : ' data-mm-empty'}>${submenus === null ? BAGS_PANEL : ''}</div></li>
          <li class="mm__item"><a class="mm__link" href="/sale.html" id="sale-link">Sale</a></li>
        </ul>
      </nav>`;
}

/** An element the page must hold. */
export function element(selector: string): HTMLElement {
    const found = document.querySelector<HTMLElement>(selector);
    assert.ok(found !== null, `the page holds ${selector}`);
    return found;
}

/** The id of the element that holds the focus; '' when it has none, null when nothing holds the focus. */
export const focused = (): string | null =>
    (document.activeElement === null || document.activeElement === document.body ? null : document.activeElement.id);

/** What an element says of itself under each attribute named; null for one it does not carry. */
export const said = (from: Element, ...names: readonly string[]): (string | null)[] =>
    names.map((name) => from.getAttribute(name));

/** Presses a key where the focus is, or on the element given; answers the event. */
export function press(key: string, init: KeyboardEventInit = {}, on: Element = document.activeElement ?? document.body): KeyboardEvent {
    const event = new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true, ...init });
    on.dispatchEvent(event);
    return event;
}

/** Clicks with the main button; answers the event. */
export function click(target: HTMLElement, init: MouseEventInit = {}): MouseEvent {
    const event = new MouseEvent('click', { bubbles: true, cancelable: true, button: 0, ...init });
    target.dispatchEvent(event);
    return event;
}

/** Makes the screen of the test's browser as wide as told; its media queries tell a crossing as a browser's do. */
export function resizeTo(width: number): void {
    const browser: unknown = Reflect.get(window, 'happyDOM');
    assert.ok(typeof browser === 'object' && browser !== null && 'setViewport' in browser
        && typeof browser.setViewport === 'function', 'the browser of the tests can be resized');
    // A media query of this browser learns what it matches only from a resize, so one comes before the change.
    window.dispatchEvent(new Event('resize'));
    browser.setViewport({ width });
}
