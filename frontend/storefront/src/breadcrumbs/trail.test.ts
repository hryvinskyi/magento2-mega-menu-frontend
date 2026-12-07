/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The trail of a product page's breadcrumbs through a menu: the link to the category the visitor came from and, going
 * outwards, the category link of each entry that encloses it, outermost first. An address is compared without a
 * trailing slash on its path; a query string makes it another address.
 */
import assert from 'node:assert/strict';
import { it } from 'node:test';
import { type MenuEntry, trailTo } from './trail.ts';

const SHOP = 'https://shop.test';

/** An entry linking to a category at `path`, inside `within`. */
const linked = (title: string, path: string, within: MenuEntry | null = null): MenuEntry => ({
    link: { address: SHOP + path, title },
    within,
});

/** An entry whose link leads to no category (or that has no link), inside `within`. */
const unlinked = (within: MenuEntry | null = null): MenuEntry => ({ link: null, within });

const men = linked('Men', '/men.html');
const tops = linked('Tops', '/men/tops.html', men);
const jackets = linked('Jackets', '/men/tops/jackets.html', tops);
const group = unlinked(men);
const tees = linked('Tees', '/men/tops/tees.html', group);
const menAgain = linked('Men', '/men.html', men);
const hoodies = linked('Hoodies', '/men/tops/hoodies.html', menAgain);
const sale = unlinked();
const saleHoodies = linked('Hoodies on sale', '/men/tops/hoodies.html', sale);
const shorts = linked('Shorts', '/men/shorts/', men);
const redBottoms = linked('Red bottoms', '/men/bottoms.html?color=red', men);

const menu: readonly MenuEntry[] = [men, tops, jackets, group, tees, menAgain, hoodies, sale, saleHoodies, shorts, redBottoms];

const rows: readonly (readonly [string, string, readonly string[]])[] = [
    ['a category in the bar is one crumb', '/men.html', ['Men']],
    ['a category below two enclosing categories is three crumbs, outermost first', '/men/tops/jackets.html', ['Men', 'Tops', 'Jackets']],
    ['an enclosing entry without a category link is skipped, the entries around it kept', '/men/tops/tees.html', ['Men', 'Tees']],
    ['an address met twice on the way is kept once', '/men/tops/hoodies.html', ['Men', 'Hoodies']],
    ['an address that differs from a link only by a trailing slash is that link', '/men/shorts', ['Men', 'Shorts']],
];

for (const [rule, path, titles] of rows) {
    it(rule, () => {
        assert.deepEqual(trailTo(menu, SHOP + path).map((link) => link.title), titles);
    });
}

it('a category linked twice is followed where it is found first in the menu', () => {
    const trail = trailTo([saleHoodies, ...menu], SHOP + '/men/tops/hoodies.html');

    assert.deepEqual(trail.map((link) => link.title), ['Hoodies on sale']);
});

it('an address the menu does not link has no trail, where an address it links has one', () => {
    const titles = ['/women.html', '/men.html'].map((path) => trailTo(menu, SHOP + path).map((link) => link.title));

    assert.deepEqual(titles, [[], ['Men']]);
});

it('a link whose address carries a query string leads to that address only, not to the address without it', () => {
    const titles = ['/men/bottoms.html', '/men/bottoms.html?color=red'].map((path) => trailTo(menu, SHOP + path).map((link) => link.title));

    assert.deepEqual(titles, [[], ['Men', 'Red bottoms']]);
});
