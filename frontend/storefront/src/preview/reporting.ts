/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The render of a draft telling the screen that shows it what a person does in the menu, hearing what that screen
 * tells it, and keeping the render where it is.
 *
 * A click names the nearest part the server marked around it. A category tab changes the view of that part
 * without picking another part. Only what happens in a menu reaches the screen.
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
 * The page names the parts the visit hid at first. Each replacement supplies its own list, including an empty
 * list when everything is visible again.
 *
 * The render says it is ready once, when every menu of the page has been started by its script — which marks a menu
 * it has started — so that what the screen tells it from then on finds a menu to act on. It listens before it says
 * so, and goes on listening.
 *
 * What the screen tells the render is believed only when both facts hold: it was posted from the origin the page
 * names, and from the window that frames the render. Anything else — another page, another frame, something posted
 * from inside the render itself — is not heard. What is heard is read by the protocol both documents share, and each
 * message is handed to what obeys messages of its name.
 *
 * Every message goes to one origin: the one the page itself names, which the render learns as a signed fact of its
 * own address. A render told no origin says nothing, hears nothing and touches nothing — it never asks the browser
 * where it is framed and never posts to whoever will take it. The listeners live as long as the document, which
 * exists for no other purpose than this render.
 */
import {
    addBlockAsked,
    drawn,
    partClicked,
    partsHidden,
    ready,
    submenuShown,
    type FromThePreview,
    type ToThePreview,
    type ToThePreviewType,
} from 'Hryvinskyi_MegaMenuApi/preview-protocol';
import { accepted, textsOf } from './rules.ts';
import { clickedTab, selectedCategory } from './tabs.ts';

/** A window a message may be posted to, as this script posts one. */
export interface MessageTarget {
    postMessage(message: unknown, targetOrigin: string): void;
}

/** What the render does with each message the screen tells it, by the message's name. */
type MessageHandlers = { readonly [K in ToThePreviewType]: (message: ToThePreview<K>) => void };

export interface EditorObeying extends MessageHandlers {
    tabChanged?(): void;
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

/** The block of JSON data the page prints the parts the render's visit hid in. */
const HIDDEN_PARTS = 'script[type="application/json"][data-mm-hidden]';

/** An item whose submenu is open, as the menu's script marks it. */
const OPEN_ITEM = '.mm__item[data-mm-open]';
const OPEN_NAME = 'data-mm-open';

/** The mark the menu's script puts on a menu it has started. */
const STARTED_NAME = 'data-mm-ready';

/** A part's identifier; null for an element the server marked with none. */
const named = (element: Element | null | undefined): string | null => {
    const part = element?.getAttribute(PART_NAME) ?? '';

    return part === '' ? null : part;
};

/** The part whose submenu the menu is showing: the open item holding no open item of its own; null when none is. */
export function shownSubmenu(page: Document): FromThePreview<'submenuShown'> {
    const open = Array.from(page.querySelectorAll(`${MENU} ${OPEN_ITEM}`));
    const item = open.find((candidate) => candidate.querySelector(OPEN_ITEM) === null);
    const partId = named(item);
    return submenuShown(partId, partId === null ? undefined : selectedCategory(item));
}

/** What the render says, once it knows whom to say it to. */
export type Telling = (message: FromThePreview) => void;

export interface Reports {
    tell: Telling;
    replaced(hidden: readonly string[]): void;
}

/** The parts the page says the render's visit hid; null when it says none, or not in the form the server prints. */
export function hiddenParts(page: Document): readonly string[] | null {
    const printed = page.querySelector(HIDDEN_PARTS)?.textContent ?? null;
    if (printed === null) {
        return null;
    }
    try {
        const parsed: unknown = JSON.parse(printed);

        return textsOf(parsed);
    } catch {
        return null;
    }
}

function reportHiddenParts(parts: readonly string[] | null, tell: Telling): void {
    if (parts !== null) {
        tell(partsHidden(parts));
    }
}

/** In Edit a click asks for a block or picks a part, never both. */
function reportClicks(page: Document, tell: Telling): void {
    page.addEventListener('click', (event) => {
        const clicked = event.target instanceof Element ? event.target : null;
        const nav = clicked?.closest<HTMLElement>(MENU);
        if (!clicked || !nav || clicked.closest('[data-mm-try]') || clickedTab(nav, clicked)) {
            return;
        }
        const part = named(clicked.closest(PART));
        if (part !== null) {
            tell(clicked.closest('[data-mm-add]') ? addBlockAsked(part) : partClicked(part));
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
    // Header search can submit directly after a suggestion or Enter, bypassing the submit event.
    for (const form of page.querySelectorAll<HTMLFormElement>('header form')) {
        form.submit = () => undefined;
    }
}

/** Report a change of part or category once, after the menu has updated all its tabs. */
function reportOpenSubmenus(page: Document, tell: Telling, actions: EditorObeying): () => void {
    let shown = submenuShown(null);
    const report = (): void => {
        const next = shownSubmenu(page);
        if (next.partId !== shown.partId || next.tabCategoryId !== shown.tabCategoryId) {
            shown = next;
            tell(next);
        }
    };
    const watching = new MutationObserver((changes) => {
        if (changes.some((change) => change.attributeName === 'aria-selected')) {
            actions.tabChanged?.();
        }
        report();
    });
    return () => {
        watching.disconnect();
        for (const menu of page.querySelectorAll(MENU)) {
            watching.observe(menu, { attributes: true, attributeFilter: [OPEN_NAME, 'aria-selected'], subtree: true });
        }
        report();
    };
}

/** Whether the menu's script has started every menu of the page. */
const everyMenuStarted = (page: Document): boolean =>
    Array.from(page.querySelectorAll(MENU)).every((menu) => menu.hasAttribute(STARTED_NAME));

/** Says the render is ready, once, as soon as every menu of the page has been started. */
function reportReady(page: Document, announce: () => void): void {
    if (everyMenuStarted(page)) {
        announce();

        return;
    }
    const watching = new MutationObserver(() => {
        if (everyMenuStarted(page)) {
            watching.disconnect();
            announce();
        }
    });
    for (const menu of page.querySelectorAll(MENU)) {
        watching.observe(menu, { attributes: true, attributeFilter: [STARTED_NAME] });
    }
}

/** Hands a message to what obeys messages of its name. */
const obey = <K extends ToThePreviewType>(obeying: MessageHandlers, message: ToThePreview<K>): void =>
    obeying[message.type](message);

/** Hears what the screen at `origin`, framing the render from `editor`, tells it; nothing posted from elsewhere. */
function hearTheEditor(view: Window, origin: string, editor: MessageTarget, obeying: EditorObeying): void {
    view.addEventListener('message', (event: MessageEvent) => {
        const message = accepted(event.data, event.origin, origin, event.source === editor);
        if (message !== null) {
            obey(obeying, message);
        }
    });
}

/**
 * Starts telling `editor` what is done in the menus of `page`, hearing what it tells the render, and keeping `page`
 * where it is; a page naming no origin is left alone, in every respect: a page that does not say which screen shows
 * it is no render of a draft, and its links are its own business.
 */
export function startReporting(
    page: Document,
    editor: MessageTarget,
    actions: EditorObeying | ((reports: Reports) => EditorObeying),
    expired = false,
): void {
    const origin = page.querySelector(`script[${EDITOR_ORIGIN}]`)?.getAttribute(EDITOR_ORIGIN) ?? '';
    const view = page.defaultView;
    if (origin === '' || origin === '*' || view === null) {
        return;
    }
    const tell: Telling = (message: FromThePreview): void => editor.postMessage(message, origin);
    const replaced = (hidden: readonly string[]): void => {
        observe();
        reportHiddenParts(hidden, tell);
    };
    const obeying = typeof actions === 'function' ? actions({ tell, replaced }) : actions;
    const observe = reportOpenSubmenus(page, tell, obeying);
    hearTheEditor(view, origin, editor, obeying);
    reportReady(page, () => {
        tell(ready());
        const token = new URL(page.URL).searchParams.get('draft');
        if (expired && token) {
            tell(drawn(token, 'expired'));
        }
    });
    reportHiddenParts(hiddenParts(page), tell);
    reportClicks(page, tell);
    observe();
    preventTravel(page);
}
