/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The bottom bar in the page. It is printed away from the menu and names, in `data-mm-bottom`, the list of the menu it
 * belongs to. What is private to a visitor or to a page is filled in here, since the bar itself is the same for
 * everybody: the link to the page being viewed, and how much the cart holds. Its Menu button is one of the drawer's
 * buttons and is heard with them.
 */
import type { MenuIntents } from '../application/menu.ts';
import { cartCount } from '../domain/cart-count.ts';
import { leadsToPlace } from '../domain/current-page.ts';
import { elementOf, isPlain } from './dom-targets.ts';
import { heldAttributes } from './held-attributes.ts';

/** The page's own search field, which the bar's Search opens. */
export interface PageSearch {
    exists(): boolean;
    /** Shows the field and puts the focus in it. */
    open(): void;
}

/** What the script that starts the menu knows about the page around it. */
export interface BottomBarHooks {
    /** Tells `told` the shop's private cart data now and each time it changes; returns the function that stops. */
    watchCart?(told: (cart: unknown) => void): () => void;
    readonly search?: PageSearch;
}

const BAR = '[data-mm-bottom]';
const LINK = 'a[data-mm-bottom-link]';
const SEARCH = '[data-mm-bottom-search]';
const COUNT = '[data-mm-bottom-count]';

const nothing = (): void => undefined;

/** Fills in the bar of the menu in `nav` and listens to it; returns the function that puts it back as printed. */
export function connectBottomBar(
    nav: HTMLElement,
    menu: Pick<MenuIntents, 'setDrawer'>,
    hooks: BottomBarHooks,
): () => void {
    const document = nav.ownerDocument;
    const list = nav.querySelector(':scope > .mm__bar')?.id ?? '';
    const bar = Array.from(document.querySelectorAll<HTMLElement>(BAR))
        .find((each) => list !== '' && each.dataset['mmBottom'] === list);
    if (bar === undefined) {
        return nothing;
    }
    const attributes = heldAttributes();
    const listening = new AbortController();
    const options = { signal: listening.signal };

    for (const link of bar.querySelectorAll<HTMLAnchorElement>(LINK)) {
        if (leadsToPlace(link.href, document.URL)) {
            attributes.set(link, 'aria-current', 'page');
        }
    }

    const { search } = hooks;
    if (search?.exists()) {
        const open = (event: Event): void => {
            event.preventDefault();
            menu.setDrawer(false);
            search.open();
        };
        const isSearch = (event: Event): boolean => Boolean(elementOf(event.target)?.closest(SEARCH));
        bar.querySelectorAll(SEARCH).forEach((link) => attributes.set(link, 'role', 'button'));
        bar.addEventListener('click', (event) => {
            if (isSearch(event) && isPlain(event)) {
                open(event);
            }
        }, options);
        bar.addEventListener('keydown', (event) => {
            if (isSearch(event) && event.key === ' ') {
                open(event);
            }
        }, options);
    }

    const counts = Array.from(bar.querySelectorAll<HTMLElement>(COUNT));
    const showCount = (cart: unknown): void => counts.forEach((count) => {
        count.textContent = cartCount(cart);
        count.hidden = count.textContent === '';
    });
    const unwatch = counts.length > 0 ? hooks.watchCart?.(showCount) : undefined;

    return () => {
        unwatch?.();
        listening.abort();
        attributes.restore();
        showCount(null);
    };
}
