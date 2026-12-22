/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The drawer in the page: a box that is a modal dialog while it is open and what it was before once it closes, the
 * buttons of the page that open and close it, and the focus. The box is the element that holds the menu together with
 * what stands under its list, where the page has one, and the `nav` itself otherwise; a theme that keeps the menu
 * among sections of its own names its block of them. The styles draw the drawer from `data-mm-dialog` on the box.
 */
import { DRAWER_TOGGLE } from './dom-parts.ts';
import { elementOf, presses } from './dom-targets.ts';
import { heldAttributes } from './held-attributes.ts';
import type { MenuIntents } from '../application/menu.ts';
import { leadsToPlace } from '../domain/current-page.ts';

/** The drawer a theme brings. */
export interface ThemeDrawer {
    /** The element that holds the menu and the theme's other sections. */
    readonly box: HTMLElement;
    /** The selector of the theme's buttons for it, anywhere in the page. */
    readonly openers: string;
    /** The selector of the sections in the box, which the theme may mark as read by nobody. */
    readonly sections: string;
}

export interface DomDrawer {
    show(open: boolean): void;
    focusInside(): void;
    /** Gives the focus back to the button used last, or to the first button in sight when a script opened it. */
    focusOpener(): void;
    /** Whether the drawer is open and the focus is in it, or on nothing at all. */
    holdsFocus(): boolean;
    toTop(): void;
    /** Hands what a visitor does to the drawer to the menu; returns the function that stops listening. */
    listen(menu: Pick<MenuIntents, 'toggleDrawer' | 'closeDrawer'>): () => void;
    /** Puts the page back as it was. */
    stop(): void;
}

/** The element that holds the menu with what stands under its list. */
const BOX = '.mm-drawer';

/** What stands under the list: the account and the language of the shop. */
const FOOT = '.mm__foot';

const CLOSE = '.mm__close';

/** What opens the list where no script does. While it stands there the styles show the list without a drawer. */
const PLAIN_OPENER = ':scope > .mm__open';

/** Marks a row of the theme's that leads where a link of the menu's own foot leads. */
const REPEATED = 'data-mm-repeated';

const FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),'
    + 'textarea:not([disabled]),summary,[tabindex]';

/** Whether the visitor can see the element: neither it nor what holds it is hidden or folded. */
function isShown(element: Element): boolean {
    const window = element.ownerDocument.defaultView;
    const folded = element.closest('details:not([open])');
    if (window === null || (folded !== null && element.parentElement !== folded) || element.closest('[hidden]') !== null
        || window.getComputedStyle(element).visibility === 'hidden') {
        return false;
    }
    for (let holder: Element | null = element; holder !== null; holder = holder.parentElement) {
        if (window.getComputedStyle(holder).display === 'none') {
            return false;
        }
    }
    return true;
}

const all = (root: ParentNode, selector: string): HTMLElement[] =>
    Array.from(root.querySelectorAll<HTMLElement>(selector));

export function domDrawer(nav: HTMLElement, theme: ThemeDrawer | undefined): DomDrawer {
    const document = nav.ownerDocument;
    const box = theme?.box ?? nav.closest<HTMLElement>(BOX) ?? nav;
    const list = nav.querySelector(':scope > .mm__bar')?.id ?? '';
    const title = nav.querySelector('.mm__top-title')?.textContent?.trim() ?? '';
    const candidates = ['.mm__burger', DRAWER_TOGGLE, ...(theme === undefined ? [] : [theme.openers])].join(',');
    const drives = (control: Element): boolean => (list !== '' && control.getAttribute('aria-controls') === list)
        || (theme !== undefined && control.matches(theme.openers));
    const openers = (): HTMLElement[] => all(document, candidates).filter(drives);
    const whileOpen = heldAttributes();
    const whileStarted = heldAttributes();
    let isOpen = false;
    let usedLast: HTMLElement | null = null;

    /** A theme's button may be any element; one that is no button is made to be one for the keyboard and a reader. */
    function nameThemeButtons(selector: string): void {
        for (const button of all(document, selector)) {
            if (!button.matches('button')) {
                whileStarted.set(button, 'role', 'button');
                whileStarted.set(button, 'tabindex', '0');
            }
            if (title !== '') {
                whileStarted.set(button, 'aria-label', title);
            }
            whileStarted.set(button, 'aria-expanded', 'false');
            whileStarted.set(button, 'aria-controls', list);
        }
    }

    /** The theme's sections are read out while the drawer is open, except the rows the menu's own foot has already. */
    function showSections(selector: string): void {
        const own = all(box, `${FOOT} a[href]`).filter((link) => link instanceof HTMLAnchorElement);
        for (const section of all(box, selector)) {
            if (section.hasAttribute('aria-hidden')) {
                whileOpen.set(section, 'aria-hidden', null);
            }
            if (section.contains(nav)) {
                continue;
            }
            for (const link of section.querySelectorAll<HTMLAnchorElement>('a[href]')) {
                if (own.some((mine) => leadsToPlace(link.href, mine.href))) {
                    whileOpen.set(link.closest('li') ?? link, REPEATED, '');
                }
            }
        }
    }

    function show(open: boolean): void {
        if (open === isOpen) {
            return;
        }
        isOpen = open;
        openers().forEach((opener) => opener.setAttribute('aria-expanded', String(open)));
        if (!open) {
            whileOpen.restore();
            return;
        }
        if (theme !== undefined) {
            showSections(theme.sections);
        }
        whileOpen.set(box, 'role', 'dialog');
        whileOpen.set(box, 'aria-modal', 'true');
        if (title !== '') {
            whileOpen.set(box, 'aria-label', title);
        }
        whileOpen.set(box, 'data-mm-dialog', '');
    }

    const isNowhere = (active: Element | null): boolean => active === null || active === document.body;

    function holdsFocus(): boolean {
        const active = document.activeElement;
        return isOpen && (isNowhere(active) || box.contains(active));
    }

    /** Keeps Tab in the open drawer, unless something else of the page, such as another dialog, holds the focus. */
    function keepFocus(event: KeyboardEvent): void {
        if (!holdsFocus()) {
            return;
        }
        const active = document.activeElement;
        const reachable = all(box, FOCUSABLE).filter((control) => control.tabIndex >= 0);
        const first = reachable.find(isShown);
        const last = reachable.reverse().find(isShown);
        const [leaving, entered] = event.shiftKey ? [first, last] : [last, first];
        if (entered !== undefined && (isNowhere(active) || active === leaving)) {
            event.preventDefault();
            entered.focus();
        }
    }

    const openerAt = (target: EventTarget | null): HTMLElement | null => {
        const found = elementOf(target)?.closest<HTMLElement>(candidates) ?? null;
        return found !== null && drives(found) ? found : null;
    };

    if (theme !== undefined) {
        nameThemeButtons(theme.openers);
    }
    const plainOpener = nav.querySelector(PLAIN_OPENER);
    const itsPlace = document.createComment('');
    plainOpener?.replaceWith(itsPlace);

    return {
        show,
        holdsFocus,
        focusInside() {
            all(box, CLOSE).find(isShown)?.focus();
        },
        focusOpener() {
            (usedLast ?? openers().find(isShown))?.focus();
        },
        toTop() {
            box.scrollTop = 0;
        },
        listen(menu) {
            const listening = new AbortController();
            const options = { signal: listening.signal };
            document.addEventListener('click', (event) => {
                const opener = openerAt(event.target);
                if (opener !== null) {
                    usedLast = opener;
                    menu.toggleDrawer();
                    return;
                }
                const close = elementOf(event.target)?.closest(CLOSE);
                if (close && box.contains(close)) {
                    menu.closeDrawer();
                }
            }, options);
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Tab') {
                    keepFocus(event);
                    return;
                }
                const opener = presses(event) ? openerAt(event.target) : null;
                if (opener !== null && !opener.matches('button')) {
                    event.preventDefault();
                    usedLast = opener;
                    menu.toggleDrawer();
                }
            }, options);
            return () => listening.abort();
        },
        stop() {
            show(false);
            whileStarted.restore();
            if (plainOpener !== null) {
                itsPlace.replaceWith(plainOpener);
            }
        },
    };
}
