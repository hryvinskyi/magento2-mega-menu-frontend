/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import { searchOf } from '../domain/search-visit.ts';
import { isGuard, permitted, postClick } from './clicks.ts';
import type { Guard } from './clicks.ts';

interface Collector {
    readonly store: number;
    readonly url: string;
    readonly guards: readonly Guard[];
}

/** What the script uses of the page's window. */
export interface ResultsPage {
    readonly document: Pick<Document, 'referrer' | 'querySelector'>;
    readonly location: Pick<Location, 'href'>;
    readonly performance: { getEntriesByType(type: string): readonly object[] };
    fetch(address: string, init: RequestInit): Promise<Response>;
}

/** What the script's own tag says; null when it says nothing usable or names an address of another shop. */
function readSearches(source: string, page: string): Collector | null {
    try {
        const value: unknown = JSON.parse(source);
        if (typeof value !== 'object' || value === null
            || !('store' in value && typeof value.store === 'number' && Number.isSafeInteger(value.store))
            || !('url' in value && typeof value.url === 'string' && value.url !== '')
            || !('guards' in value && Array.isArray(value.guards) && value.guards.every(isGuard))) {
            return null;
        }
        const url = new URL(value.url, page);

        return url.origin === new URL(page).origin ? { store: value.store, url: url.href, guards: value.guards } : null;
    } catch {
        return null;
    }
}

/** How the browser came to the page; '' when it does not say. */
function navigationOf(performance: ResultsPage['performance']): string {
    const [entry] = performance.getEntriesByType('navigation');

    return entry !== undefined && 'type' in entry && typeof entry.type === 'string' ? entry.type : '';
}

/** Tell the shop of the search this page answers, once, when it is one and the visitor's choices allow it. */
export function reportSearch(page: ResultsPage): void {
    const source = page.document.querySelector('script[data-mm-search]')?.getAttribute('data-mm-search');
    const address = page.location.href;
    const collector = source ? readSearches(source, address) : null;
    const search = searchOf({
        address,
        referrer: page.document.referrer,
        navigation: navigationOf(page.performance),
    });
    if (collector === null || search === null || !permitted(collector.guards, page)) {
        return;
    }
    void postClick((url, init) => page.fetch(url, init), collector.url, { store: collector.store, ...search });
}
