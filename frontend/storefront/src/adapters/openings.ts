/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import { openingCounter, openingMessage } from '../domain/openings.ts';
import { barKeyOf, panelHashOf, permitted, postClick, readClicks } from './clicks.ts';
import { BAR_ITEM, partById } from './dom-parts.ts';

export interface OpeningReporter {
    /** A person opened this submenu; only one of the bar's own items is counted. */
    opened(submenu: string): void;
    /** A person used a link inside the submenu of the bar's item with this key. */
    followed(top: string): void;
    /** Tell what is held and stop watching the page. */
    stop(): void;
}

const nothing = (): void => undefined;

/**
 * Tells the shop which submenus of the bar were opened, when the page is left or hidden, by the same settings and
 * under the same permissions as its clicks. The permission is asked at the opening and again before anything is sent.
 */
export function reportOpenings(nav: HTMLElement, host: Window, isBar: () => boolean): OpeningReporter {
    const source = nav.dataset['mmClick'];
    const collector = source ? readClicks(source, host.location.href) : null;
    if (collector === null) {
        return { opened: nothing, followed: nothing, stop: nothing };
    }
    const { menu, store, bar, guards, url } = collector;
    const counter = openingCounter();
    const listening = new AbortController();
    const { document } = host;
    const allowed = (): boolean => {
        const allows = permitted(guards, host);
        if (!allows) {
            counter.drop();
        }
        return allows;
    };
    const tell = (): void => {
        if (!allowed()) {
            return;
        }
        for (const tally of counter.take()) {
            void postClick((address, init) => host.fetch(address, init), url, openingMessage({ menu, store, bar }, tally));
        }
    };
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') {
            tell();
        }
    }, { signal: listening.signal });
    host.addEventListener('pagehide', tell, { signal: listening.signal });

    return {
        opened(submenu) {
            const item = partById(nav, submenu)?.parentElement;
            if (!item?.matches(BAR_ITEM) || nav.hasAttribute('data-mm-edit')) {
                return;
            }
            const top = barKeyOf(item);
            const panel = panelHashOf(item);
            if (top !== null && panel !== null && allowed()) {
                counter.opened({ top, panel, phone: !isBar() });
            }
        },
        followed: (top) => counter.followed(top),
        stop() {
            tell();
            listening.abort();
        },
    };
}
