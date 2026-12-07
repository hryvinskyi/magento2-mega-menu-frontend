/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The phone drawer of a theme built on the platform's own script library, driven the way the theme's own menu script
 * drove it before the menu took that script's place. The theme prints a button marked `data-action="toggle-nav"` and
 * styles its drawer by two classes on the root element: opening puts on the first at once and the second after a
 * short delay, so the drawer slides in; closing takes off the second at once and the first once the slide is over.
 * The dark layer beside an open drawer is drawn on that same button, so a click on it closes the drawer too. A page
 * without the button has no drawer control here, and nothing on it reacts. The drawer is the theme's block of
 * sections, which its styles slide in; only a menu that stands inside it is connected to it.
 *
 * That block is also marked as hidden from assistive technology while nobody is reading it, and the mark stays on
 * once the screen is wide enough for the block to be the bar everyone can see and use. While the menu is the bar,
 * the mark is therefore taken off the block that holds it, and put back as it was once the menu is the drawer
 * again, where a closed drawer is rightly hidden.
 */
import type { Scheduler } from '../application/ports.ts';

/** The theme's own button, by the attribute the theme prints on it. */
export const THEME_BUTTON = '[data-action="toggle-nav"]';

/** The theme's drawer: its block of sections, by the class the theme prints on it and styles to slide in. */
export const THEME_DRAWER = '.nav-sections';

/** The class put on the root element first when the drawer opens, and taken off last when it closes. */
export const OPENING = 'nav-before-open';

/** The class that shows the drawer open. */
export const OPEN = 'nav-open';

/** How long after the first class the second is put on, in milliseconds. */
export const OPEN_DELAY = 42;

/** How long after the second class is taken off the first is taken off too, in milliseconds. */
export const CLOSE_DELAY = 300;

/** The attribute that marks an element, and everything inside it, as hidden from assistive technology. */
export const HIDDEN_FROM_ASSISTIVE = 'aria-hidden';

/** The value of that attribute which hides; anything else, and its absence, leave the element readable. */
export const HIDDEN = 'true';

/** Whether the screen is as wide as the menu's bar: says so now, tells each crossing, and stops telling. */
export interface BarWidth {
    isBar(): boolean;
    watch(changed: (isBar: boolean) => void): () => void;
}

/** What is told each time the drawer opens or closes: the core, whose menu is one of the drawer's sections. */
export interface DrawerListener {
    setDrawer(open: boolean): void;
}

export interface DrawerPorts {
    readonly timers: Pick<Scheduler, 'after'>;
    readonly barWidth: BarWidth;
}

const nothing = (): void => undefined;

/**
 * Connects the theme's button, Escape and the bar's width to the drawer of the block the menu stands in; returns
 * the function that removes every listener and cancels a class still waiting to change. What it set and what it
 * took off are left as they stand: it changes nothing back that nobody asked it to change.
 */
export function connectThemeDrawer(nav: HTMLElement, ports: DrawerPorts, listener: DrawerListener): () => void {
    const document = nav.ownerDocument;
    const root = document.documentElement;
    const listening = new AbortController();
    const options = { signal: listening.signal };
    let open = false;
    let cancelPending = nothing;
    /** The block whose mark this adapter took off, and only that one. */
    let unmarked: Element | null = null;

    /**
     * Takes the mark of a block nobody is reading off the block that holds the menu while the menu is the bar, and
     * puts it back on that same block while the menu is the drawer.
     */
    function readable(isBar: boolean): void {
        if (!isBar) {
            unmarked?.setAttribute(HIDDEN_FROM_ASSISTIVE, HIDDEN);
            unmarked = null;
            return;
        }
        const block = nav.closest(`[${HIDDEN_FROM_ASSISTIVE}="${HIDDEN}"]`);
        if (block === null) {
            return;
        }
        unmarked = block;
        block.removeAttribute(HIDDEN_FROM_ASSISTIVE);
    }

    function drawerTo(next: boolean): void {
        if (next === open) {
            return;
        }
        open = next;
        cancelPending();
        if (next) {
            root.classList.add(OPENING);
            cancelPending = ports.timers.after(OPEN_DELAY, () => root.classList.add(OPEN));
        } else {
            root.classList.remove(OPEN);
            cancelPending = ports.timers.after(CLOSE_DELAY, () => root.classList.remove(OPENING));
        }
        listener.setDrawer(next);
    }

    document.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest(THEME_BUTTON) !== null) {
            drawerTo(!open);
        }
    }, options);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            drawerTo(false);
        }
    }, options);
    readable(ports.barWidth.isBar());
    const unwatch = ports.barWidth.watch((isBar) => {
        readable(isBar);
        if (isBar) {
            drawerTo(false);
        }
    });

    return () => {
        listening.abort();
        unwatch();
        cancelPending();
    };
}
