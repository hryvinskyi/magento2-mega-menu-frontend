/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The render of a draft telling the screen that shows it what a person does in the menu, and keeping the render
 * where it is.
 *
 * The part is the nearest ancestor of what was clicked that the server marked with one, so a click on a link, on a
 * tab or on a picture inside a block each name the part they stand in. Only what happens in a menu reaches the
 * screen, and reporting it leaves the click itself alone: what a click would otherwise do is the concern below.
 *
 * Nothing in the render leads anywhere. The draft stands in the shop's own header, so the render carries the shop's
 * own addresses — a logo, a search, a cart — beside the menu's own, and loading any of them into the frame would
 * leave the person looking at a page of the shop in place of the menu they were working on. Only what would travel
 * is stopped: a link with an address, and a form being sent. Everything else is left to happen, because a click
 * that leads nowhere costs the render nothing and the page may need it — a menu or a header that opens on what the
 * browser does with a click goes on opening, and an open submenu is one of the two things the render reports.
 *
 * Which submenu is open is read from the mark the menu's script writes on an open item, and the innermost open item
 * is the one a person is looking at. The render says so each time that changes, and says it shows none when the last
 * one closes.
 *
 * Every message goes to one origin: the one the page itself names, which the render learns as a signed fact of its
 * own address. A render told no origin says nothing and touches nothing — it never asks the browser where it is
 * framed and never posts to whoever will take it. The listeners live as long as the document, which exists for no
 * other purpose than this render.
 */
import { partClicked, submenuShown, type PreviewMessage } from './editor-messages.ts';

/** A window a message may be posted to, as this script posts one. */
export interface MessageTarget {
    postMessage(message: unknown, targetOrigin: string): void;
}

/** The attribute the page prints the origin of the screen that shows the render in, on this script's own element. */
const EDITOR_ORIGIN = 'data-mm-editor';

/** A menu the server wrote. */
const MENU = 'nav[data-mm]';

/** Anything the server marked as a part of the menu. */
const PART = '[data-mm-part]';
const PART_NAME = 'data-mm-part';

/** A link that carries an address, which is what a click on it would take the browser to. */
const ADDRESS = 'a[href]';

/** An item whose submenu is open, as the menu's script marks it. */
const OPEN_ITEM = '.mm__item[data-mm-open]';
const OPEN_NAME = 'data-mm-open';

/** A part's identifier; null for an element the server marked with none. */
const named = (element: Element | null | undefined): string | null => {
    const part = element?.getAttribute(PART_NAME) ?? '';

    return part === '' ? null : part;
};

/** The part whose submenu the menu is showing: the open item holding no open item of its own; null when none is. */
function shownPart(page: Document): string | null {
    const open = Array.from(page.querySelectorAll(`${MENU} ${OPEN_ITEM}`));

    return named(open.find((item) => item.querySelector(OPEN_ITEM) === null));
}

/** What the render says, once it knows whom to say it to. */
type Telling = (message: PreviewMessage) => void;

/** Every click in a menu of the page: it names the part it was in. */
function reportClicks(page: Document, tell: Telling): void {
    page.addEventListener('click', (event) => {
        const clicked = event.target instanceof Element ? event.target : null;
        if (clicked === null || clicked.closest(MENU) === null) {
            return;
        }
        const part = named(clicked.closest(PART));
        if (part !== null) {
            tell(partClicked(part));
        }
    });
}

/**
 * Keeps the render where it is: a click that would travel to an address of the shop travels nowhere, and neither
 * does a form. A click on anything else is left exactly as it was, and every listener of the page still hears it —
 * refusing what a click would do is not refusing the click.
 */
function preventTravel(page: Document): void {
    page.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest(ADDRESS) !== null) {
            event.preventDefault();
        }
    });
    page.addEventListener('submit', (event) => {
        event.preventDefault();
    });
}

/** Every change of which submenu the page is showing, as the menu's script marks one open or closed. */
function reportOpenSubmenus(page: Document, tell: Telling): void {
    let shown: string | null = null;
    const watching = new MutationObserver(() => {
        const next = shownPart(page);
        if (next !== shown) {
            shown = next;
            tell(submenuShown(next));
        }
    });
    for (const menu of page.querySelectorAll(MENU)) {
        watching.observe(menu, { attributes: true, attributeFilter: [OPEN_NAME], subtree: true });
    }
}

/**
 * Starts telling `editor` what is done in the menus of `page`, and keeping `page` where it is; a page naming no
 * origin is left alone, in both respects: a page that does not say which screen shows it is no render of a draft,
 * and its links are its own business.
 */
export function startReporting(page: Document, editor: MessageTarget): void {
    const origin = page.querySelector(`script[${EDITOR_ORIGIN}]`)?.getAttribute(EDITOR_ORIGIN) ?? '';
    if (origin === '') {
        return;
    }
    const tell: Telling = (message: PreviewMessage): void => editor.postMessage(message, origin);
    reportClicks(page, tell);
    reportOpenSubmenus(page, tell);
    preventTravel(page);
}
