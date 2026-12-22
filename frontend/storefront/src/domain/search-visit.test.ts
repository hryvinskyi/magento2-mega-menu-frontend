/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { searchOf } from './search-visit.ts';

const results = 'https://shop.test/de/catalogsearch/result/';
const visit = { address: `${results}?q=work+bag`, referrer: 'https://shop.test/de/bags.html?color=4', navigation: 'navigate' };

describe('a visit of the results page that is a search of its own', () => {
    const cases = [
        ['typed on a page of the shop', visit, { search: 'work bag', from: '/de/bags.html' }],
        ['begun at another site', { ...visit, referrer: 'https://find.test/?q=x' }, { search: 'work bag', from: '' }],
        ['begun nowhere', { ...visit, referrer: '' }, { search: 'work bag', from: '' }],
        ['the page loaded again', { ...visit, navigation: 'reload' }, null],
        ['the browser going back', { ...visit, navigation: 'back_forward' }, null],
        ['the next page of the results', { ...visit, address: `${results}?q=work+bag&p=2` }, null],
        ['no words', { ...visit, address: `${results}?q=+` }, null],
        ['no search', { ...visit, address: results }, null],
    ] as const;
    for (const [name, page, expected] of cases) {
        it(name, () => assert.deepEqual(searchOf(page), expected));
    }
});
