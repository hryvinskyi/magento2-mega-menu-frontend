/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import { BAR_ITEM } from './dom-parts.ts';

export interface Guard {
    readonly api: string;
    readonly category: string;
}

interface Collector {
    readonly menu: number;
    readonly store: number;
    readonly bar: string;
    readonly url: string;
    readonly guards: readonly Guard[];
}

interface Navigation extends Pick<Collector, 'menu' | 'store' | 'bar'> {
    readonly panel: string | null;
    readonly top: string;
    readonly link: string;
    readonly phone: boolean;
}

const active = new WeakMap<HTMLElement, AbortController>();
const id = (value: unknown): value is number => typeof value === 'number' && Number.isSafeInteger(value) && value > 0;
const hash = (value: unknown): value is string => typeof value === 'string' && /^[a-f0-9]{40}$/.test(value);
const key = (value: unknown): value is string => typeof value === 'string' && /^[a-zA-Z0-9_:@-]{1,96}$/.test(value);
export const isGuard = (value: unknown): value is Guard => typeof value === 'object' && value !== null
    && 'api' in value && key(value.api) && 'category' in value && key(value.category);

export function readClicks(source: string, page: string): Collector | null {
    try {
        const value: unknown = JSON.parse(source);
        if (!value || typeof value !== 'object'
            || !('menu' in value && id(value.menu)) || !('store' in value && id(value.store))
            || !('bar' in value && hash(value.bar)) || !('url' in value && typeof value.url === 'string' && value.url)
            || !('guards' in value && Array.isArray(value.guards) && value.guards.every(isGuard))) {
            return null;
        }
        const url = new URL(value.url, page);
        if (url.origin !== new URL(page).origin || !/^https?:$/.test(url.protocol)) {
            return null;
        }
        return { menu: value.menu, store: value.store, bar: value.bar, url: url.href, guards: value.guards };
    } catch {
        return null;
    }
}

export function permitted(guards: readonly Guard[], host: object): boolean {
    try {
        return guards.every(({ api, category }) => {
            const provider: unknown = Reflect.get(host, api);
            return provider !== null && typeof provider === 'object' && 'allows' in provider
                && typeof provider.allows === 'function' && provider.allows(category) === true;
        });
    } catch {
        return false;
    }
}

/** Send one message of the page. The request belongs to a navigation and may finish after the page is gone. */
export async function postClick(
    send: (url: string, init: RequestInit) => Promise<Response>,
    url: string,
    message: object,
): Promise<boolean> {
    try {
        const response = await send(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(message),
            mode: 'same-origin',
            credentials: 'same-origin',
            redirect: 'error',
            referrerPolicy: 'no-referrer',
            keepalive: true,
            signal: AbortSignal.timeout(4000),
        });
        return response.ok;
    } catch {
        return false;
    }
}

/** The key an item of the bar is counted under; null for one the shop could not count. */
export function barKeyOf(item: Element): string | null {
    const found = item.getAttribute('data-mm-key');
    return key(found) ? found : null;
}

/** The version of the submenus an item of the bar shows; null while its own is not in the page. */
export function panelHashOf(item: Element): string | null {
    const found = item.querySelector(':scope > [data-mm-panel] > [data-mm-panel-hash]')?.getAttribute('data-mm-panel-hash');
    return hash(found) ? found : null;
}

/**
 * Observe the native activation after menu and document handlers have had a chance to cancel it. `followed` is told
 * the bar item's key of each click that is sent and was made inside the item's submenu.
 */
export function listenForClicks(
    nav: HTMLElement,
    host: Window,
    isBar: () => boolean,
    followed: (top: string) => void,
): () => void {
    active.get(nav)?.abort();
    const source = nav.dataset['mmClick'];
    const collector = source && readClicks(source, host.location.href);
    if (!collector) {
        return () => undefined;
    }
    const listening = new AbortController();
    active.set(nav, listening);
    const { menu, store, bar, guards, url } = collector;
    const visit = (event: MouseEvent): void => {
        if (!event.isTrusted || event.defaultPrevented || event.button !== (event.type === 'click' ? 0 : 1)
            || !(event.target instanceof Element) || nav.hasAttribute('data-mm-edit')
            || event.target.closest('nav[data-mm]') !== nav) {
            return;
        }
        const anchor = event.target.closest<HTMLAnchorElement>('a[data-mm-link][href]:not([download])');
        const item = anchor?.closest(BAR_ITEM);
        const top = item ? barKeyOf(item) : null;
        const link = anchor?.dataset['mmLink'];
        if (!anchor || !item || top === null || !key(link) || !anchor.getAttribute('href')?.trim()
            || !/^https?:$/.test(anchor.protocol)) {
            return;
        }
        const inPanel = anchor.closest('[data-mm-panel]') !== null;
        const panel = inPanel ? panelHashOf(item) : null;
        if ((inPanel && panel === null) || (!inPanel && top !== link) || !permitted(guards, host)) {
            return;
        }
        if (inPanel) {
            followed(top);
        }
        void postClick((address, init) => host.fetch(address, init), url, {
            menu, store, bar, panel, top, link, phone: !isBar(),
        } satisfies Navigation);
    };
    const options = { signal: listening.signal, passive: true };
    host.addEventListener('click', visit, options);
    host.addEventListener('auxclick', visit, options);
    return () => listening.abort();
}
