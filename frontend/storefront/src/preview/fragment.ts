/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import { drawn, type FromThePreview } from 'Hryvinskyi_MegaMenuApi/preview-protocol';
import { showDrafts, textsOf, type DraftShowing } from 'Hryvinskyi_StorefrontPreview/preview-frame';
import { barRoom } from './bar-room.ts';
import { BOTTOM_BAR } from './bottom-bar.ts';

export interface MenuFragment {
    readonly nav: HTMLElement;
    /** The bottom bar of the menu; null for a menu without one. */
    readonly bottom: HTMLElement | null;
    readonly styles: CSSStyleSheet;
    readonly hidden: readonly string[];
    /** The markup and the styles as the shop answered them, by which two answers are told to be the same. */
    readonly written: string;
}

/** What the shop answers for a draft: its menu, or none for a menu that is switched off. */
export type Fragment = MenuFragment | { readonly nav: null; readonly styles: null; readonly hidden: readonly [] };

/** The one `nav` a piece of the shop's markup holds, read off the page; undefined when it holds anything else. */
function onlyNav(page: Document, markup: string, selector: string): HTMLElement | undefined {
    const nav = new DOMParser().parseFromString(markup, 'text/html').body.firstElementChild;
    return nav instanceof HTMLElement && nav.matches(selector) && !nav.nextElementSibling ? page.adoptNode(nav) : undefined;
}

/** Parse the shop's own server-rendered markup off the page before scheduling any change to the live menu. */
function fragment(page: Document, body: unknown): Fragment | null {
    if (!body || typeof body !== 'object' || !('nav' in body) || typeof body.nav !== 'string'
        || !('styles' in body) || typeof body.styles !== 'string' || !('hidden' in body)) {
        return null;
    }
    const hidden = textsOf(body.hidden);
    const written = 'bottom' in body ? body.bottom : '';
    if (typeof written !== 'string') {
        return null;
    }
    if (body.nav === '' && body.styles === '' && written === '' && hidden?.length === 0) {
        return { nav: null, styles: null, hidden: [] };
    }
    const nav = onlyNav(page, body.nav, 'nav[data-mm]');
    const bottom = written === '' ? null : onlyNav(page, written, BOTTOM_BAR);
    if (!hidden || !nav?.querySelector(':scope > .mm__bar') || bottom === undefined) {
        return null;
    }
    const styles = new CSSStyleSheet();
    styles.replaceSync(body.styles);
    return { nav, bottom, styles, hidden, written: JSON.stringify([body.nav, written, body.styles]) };
}

/** The menu the page shows; null when it shows none. */
export const menuOf = (page: Document): HTMLElement | null => page.querySelector('nav[data-mm]');

/** The draft a page was drawn from when it was loaded. */
export interface LoadedDraft {
    /** Its token; null for a page that shows none. */
    readonly token: string | null;
    /** Whether the page still shows what it was loaded with, so that asking for this draft fetches nothing. */
    stillShown(): boolean;
}

const NOT_LOADED: LoadedDraft = { token: null, stillShown: () => false };

/** Shows newer drafts of the menu; a draft that is shown is told of with the room its bar has. */
export function showDraft(
    view: Window,
    address: string | null,
    tell: (message: FromThePreview<'drawn'>) => void,
    swap: (next: Fragment) => boolean,
    loaded: LoadedDraft = NOT_LOADED,
): DraftShowing {
    const page = view.document;

    return showDrafts(view, {
        address,
        openedWith: loaded.token,
        stillShown: loaded.stillShown,
        parse: (answer) => fragment(page, answer),
        swap,
        drawn: (token, outcome) => tell(outcome === 'shown'
            ? drawn(token, outcome, barRoom(view, menuOf(page)))
            : drawn(token, outcome)),
    });
}
