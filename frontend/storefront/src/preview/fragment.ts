/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import { drawn } from 'Hryvinskyi_MegaMenuApi/preview-protocol';
import { barRoom } from './bar-room.ts';
import { BOTTOM_BAR } from './bottom-bar.ts';
import type { Telling } from './reporting.ts';
import { latestRequest, textsOf } from './rules.ts';

export type Fragment = {
    readonly nav: HTMLElement;
    /** The bottom bar of the menu; null for a menu without one. */
    readonly bottom: HTMLElement | null;
    readonly styles: CSSStyleSheet;
    readonly hidden: readonly string[];
    /** The markup and the styles as the shop answered them, by which two answers are told to be the same. */
    readonly written: string;
} | { readonly nav: null; readonly styles: null; readonly hidden: readonly [] };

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

/** Work done with the next drawing of the page; at once in a tab out of sight, which the browser does not draw. */
function whenDrawn(view: Window, work: () => void): void {
    if (view.document.visibilityState === 'hidden') {
        work();
        return;
    }
    view.requestAnimationFrame(work);
}

export function showDraft(
    view: Window,
    address: string | null,
    tell: Telling,
    swap: (next: Fragment) => boolean,
) {
    const next = latestRequest();
    let pending: AbortController | undefined;
    const cancel = (): void => pending?.abort();
    view.addEventListener('pagehide', cancel);

    function show(token: string): void {
        cancel();
        const controller = new AbortController();
        pending = controller;
        const current = next();
        const deadline = AbortSignal.timeout(10000);
        const signal = AbortSignal.any([controller.signal, deadline]);
        const active = (): boolean => current() && !controller.signal.aborted;
        const refuse = (): void => {
            if (active()) {
                controller.abort();
                tell(drawn(token, 'refused'));
            }
        };
        deadline.addEventListener('abort', refuse, { once: true, signal: controller.signal });

        async function fetchMenu(): Promise<void> {
            const url = address && new URL(address, view.location.href);
            if (!url || url.origin !== view.location.origin) {
                refuse();
                return;
            }
            url.searchParams.set('draft', token);
            const response = await view.fetch(url.href, {
                mode: 'same-origin', redirect: 'error', cache: 'no-store', signal,
                headers: { Accept: 'application/json' },
            });
            if (!active()) {
                return;
            }
            if (!response.ok) {
                controller.abort();
                tell(drawn(token, response.status === 410 ? 'expired' : 'refused'));
                return;
            }
            const data: unknown = await response.json();
            if (!active()) {
                return;
            }
            const menu = fragment(view.document, data);
            if (!menu) {
                refuse();
                return;
            }
            deadline.removeEventListener('abort', refuse);
            whenDrawn(view, () => {
                if (!active()) {
                    return;
                }
                let shown: boolean;
                try {
                    shown = swap(menu);
                } catch {
                    refuse();
                    return;
                }
                tell(shown ? drawn(token, 'shown', barRoom(view, menuOf(view.document))) : drawn(token, 'refused'));
            });
        }
        void fetchMenu().catch(refuse);
    }

    return { show, cancel };
}
