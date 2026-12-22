/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The number that stands on the bag comes from the shop's private cart data, which is another script's: a cart that
 * holds something shows how much, and an empty one, or data in a form nobody expects, shows no number.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { cartCount } from './cart-count.ts';

const cases: readonly (readonly [string, unknown, string])[] = [
    ['a number of items', { summary_count: 2 }, '2'],
    ['a number the shop sent as text', { summary_count: '12' }, '12'],
    ['a part of a unit, as a product sold by weight counts', { summary_count: 1.5 }, '1.5'],
    ['nothing', { summary_count: 0 }, ''],
    ['no count, as before the first cart', {}, ''],
    ['a count that is no number', { summary_count: 'two' }, ''],
    ['no data at all', undefined, ''],
];

describe('the number on the bag', () => {
    for (const [holds, cart, shown] of cases) {
        it(`of a cart that holds ${holds} reads "${shown}"`, () => {
            assert.equal(cartCount(cart), shown);
        });
    }
});
