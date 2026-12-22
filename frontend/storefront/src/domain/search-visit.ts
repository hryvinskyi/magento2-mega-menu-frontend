/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

export interface Visit {
    readonly address: string;
    readonly referrer: string;
    /** How the browser came to the page, in the words of its navigation timing. */
    readonly navigation: string;
}

export interface Search {
    readonly search: string;
    /** The path of the shop's page the search was typed on; '' when it began elsewhere. */
    readonly from: string;
}

const WORDS = 'q';

/** An address as the browser writes it: its origin, its path and what it asks for. */
const ADDRESS = /^(https?:\/\/[^/?#]+)([^?#]*)(?:\?([^#]*))?/;

/** The words of the one thing an address asks for; '' when it asks for something else as well, or badly. */
function wordsOf(query: string): string {
    const [name, value, ...rest] = query.split(/[=&]/);
    if (name !== WORDS || value === undefined || rest.length > 0) {
        return '';
    }
    try {
        return decodeURIComponent(value.replaceAll('+', ' ')).trim();
    } catch {
        return '';
    }
}

/**
 * The search a visit of the results page is; null when the visit only looks at one again.
 *
 * A search is a fresh visit of an address that asks for words and nothing else: a reload, a step back, the next page
 * of the results, a filter and another order all show a search that was counted.
 */
export function searchOf({ address, referrer, navigation }: Visit): Search | null {
    const [, shop, , query = ''] = ADDRESS.exec(address) ?? [];
    const search = navigation === 'navigate' ? wordsOf(query) : '';
    const [, site, path = ''] = ADDRESS.exec(referrer) ?? [];

    return search === '' ? null : { search, from: site === shop ? path : '' };
}
