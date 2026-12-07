/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The trail a product page's breadcrumbs take through a menu to the category the visitor came from: the menu's link
 * to that category and, going outwards, the category link of each entry that encloses it, outermost first.
 *
 * Two addresses are the same when they differ only by a trailing slash on the path (the shop answers a category at
 * both) or by a fragment. A query string makes another address: a link that carries one leads to a filtered view of
 * a category, named after the filter, and the address the trail is asked for never carries one.
 */

/** A link of the menu that leads to a category: its address and the name a visitor reads. */
export interface MenuLink {
    readonly address: string;
    readonly title: string;
}

/** An entry of the menu: its own link to a category, if it has one, and the entry that encloses it. */
export interface MenuEntry {
    readonly link: MenuLink | null;
    readonly within: MenuEntry | null;
}

/** An address as it is compared: without its fragment, and without a trailing slash on its path. */
function comparable(address: string): string {
    const [withoutFragment = ''] = address.split('#', 1);
    const query = withoutFragment.indexOf('?');
    const path = query === -1 ? withoutFragment : withoutFragment.slice(0, query);
    const rest = query === -1 ? '' : withoutFragment.slice(query);
    return path.replace(/\/+$/, '') + rest;
}

/**
 * The trail to `address` through `entries` (the menu's entries, in the page's order): the first entry whose link
 * leads there and the links of the entries around it, outermost first, each address once. Empty when no entry's
 * link leads there.
 */
export function trailTo(entries: readonly MenuEntry[], address: string): readonly MenuLink[] {
    const wanted = comparable(address);
    const found = entries.find((entry) => entry.link !== null && comparable(entry.link.address) === wanted);
    const outwards: MenuLink[] = [];
    for (let entry = found ?? null; entry !== null; entry = entry.within) {
        if (entry.link !== null) {
            outwards.push(entry.link);
        }
    }
    const seen = new Set<string>();
    return outwards.reverse().filter((link) => {
        const key = comparable(link.address);
        if (seen.has(key)) {
            return false;
        }
        seen.add(key);
        return true;
    });
}
