/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Figures on the menu of the render, such as how often each link was clicked.
 *
 * A figure names a bar item and a link by their click keys and stands on that link; one for something the menu does
 * not draw is left out. Two elements of a submenu may carry the same key, a tab and the link to all of its category:
 * the first of them holds the figure. An item whose submenu opens on a click carries its link inside the submenu, and
 * its figure still stands on the item's title.
 *
 * From the first figures on, the screen that shows the render alone decides which submenu is open. The menu's own
 * script goes on running, so what would make it open or close something is stopped on its way in. A click names the
 * bar item it lands on to that screen, or shows the tab it lands on, and does nothing else; the arrow keys still move
 * between tabs.
 */
import { barItemPicked, type Figure, type ToThePreview } from 'Hryvinskyi_MegaMenuApi/preview-protocol';
import { BAR_ITEM, TAB } from '../adapters/dom-parts.ts';
import { FIGURE_STYLES } from './figure-styles.ts';
import type { Telling } from './reporting.ts';
import { shadedLength } from './rules.ts';
import { selectTab } from './tabs.ts';

export interface FiguresOver {
    /** Shows these figures from now on, in place of the ones before. */
    take(message: ToThePreview<'figures'>): void;
    /** Puts the figures on a menu. */
    draw(nav: HTMLElement): void;
    /** Opens the submenu the figures ask for, and closes any other. */
    open(nav: HTMLElement): void;
    /** Keeps the tab a person chose on a menu drawn in place of another. */
    follow(previous: HTMLElement, nav: HTMLElement): void;
    /** Puts the figures' looks above the menu's, which a menu drawn in place of another brings with it. */
    wear(): void;
}

const FIGURE = 'data-mm-figure';
const LENGTH = '--mm-figure-length';
const KEY = 'data-mm-key';
const LINK = 'data-mm-link';

const withValue = (within: Element, selector: string, name: string, value: string): HTMLElement | null =>
    Array.from(within.querySelectorAll<HTMLElement>(selector)).find((each) => each.getAttribute(name) === value) ?? null;

const barItem = (nav: HTMLElement, key: string | null): HTMLElement | null =>
    key === null ? null : withValue(nav, BAR_ITEM, KEY, key);

/** The element a figure stands on; null when the menu does not draw the link it is for. */
function holderOf(nav: HTMLElement, { top, link }: Figure): HTMLElement | null {
    const item = barItem(nav, top);
    const target = item && withValue(item, `[${LINK}]`, LINK, link);

    return target && link === top ? item.querySelector<HTMLElement>(':scope > .mm__link') : target;
}

function clear(nav: HTMLElement): void {
    for (const figure of nav.querySelectorAll(`[${FIGURE}]`)) {
        figure.parentElement?.style.removeProperty(LENGTH);
        figure.remove();
    }
}

export function figuresOver(view: Window, menu: () => HTMLElement | null, tell: Telling): FiguresOver {
    const page = view.document;
    let taken: ToThePreview<'figures'> | null = null;
    const looks = new CSSStyleSheet();
    const wear = (): void => {
        page.adoptedStyleSheets = [...page.adoptedStyleSheets.filter((sheet) => sheet !== looks), looks];
    };

    function pick(clicked: Element): void {
        const nav = menu();
        if (!nav?.contains(clicked)) {
            return;
        }
        const tab = clicked.closest(TAB);
        if (tab) {
            selectTab(nav, tab);
            return;
        }
        const key = clicked.closest('[data-mm-panel]') ? null : clicked.closest(BAR_ITEM)?.getAttribute(KEY);
        if (key) {
            tell(barItemPicked(key));
        }
    }

    /** Stops, before the menu's script hears it, everything that would open or close a submenu. */
    function decideAlone(): void {
        const onTheWayIn = { capture: true };
        for (const name of ['pointerover', 'pointerleave', 'focusin']) {
            view.addEventListener(name, (event) => event.stopImmediatePropagation(), onTheWayIn);
        }
        view.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.stopImmediatePropagation();
            }
        }, onTheWayIn);
        view.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopImmediatePropagation();
            if (event.target instanceof Element) {
                pick(event.target);
            }
        }, onTheWayIn);
    }

    const chosenTab = (item: Element | null): string | null =>
        item?.querySelector(`${TAB}[aria-selected="true"]`)?.getAttribute(LINK) ?? null;

    return {
        take(message) {
            if (taken === null) {
                looks.replaceSync(FIGURE_STYLES);
                wear();
                decideAlone();
            }
            taken = message;
        },
        draw(nav) {
            const entries = taken?.entries ?? [];
            clear(nav);
            nav.toggleAttribute('data-mm-figures', entries.length > 0);
            for (const entry of entries) {
                const holder = holderOf(nav, entry);
                if (!holder) {
                    continue;
                }
                const figure = page.createElement('span');
                figure.setAttribute(FIGURE, '');
                figure.textContent = entry.text;
                holder.append(figure);
                if (entry.share !== null) {
                    holder.style.setProperty(LENGTH, `${shadedLength(entry.share)}%`);
                }
            }
        },
        open(nav) {
            nav.dispatchEvent(new CustomEvent('mm:reveal', { detail: barItem(nav, taken?.open ?? null) }));
        },
        follow(previous, nav) {
            const key = taken?.open ?? null;
            const chosen = chosenTab(barItem(previous, key));
            const item = barItem(nav, key);
            const tab = chosen === null || item === null ? null : withValue(item, TAB, LINK, chosen);
            if (tab) {
                selectTab(nav, tab);
            }
        },
        wear,
    };
}
