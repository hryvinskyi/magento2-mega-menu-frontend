/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The keys that move between the tabs of a tabbed submenu: the arrows go round, Home and End go to either end, and
 * every other key is left to the browser.
 */
import assert from 'node:assert/strict';
import { it } from 'node:test';
import { tabAfterKey } from './tabs.ts';

const rows: readonly (readonly [string, string, number, number | null])[] = [
    ['Right at the last tab wraps to the first', 'ArrowRight', 3, 0],
    ['Right moves to the next tab', 'ArrowRight', 1, 2],
    ['Left at the first tab wraps to the last', 'ArrowLeft', 0, 3],
    ['Down moves to the next tab, as Right does', 'ArrowDown', 1, 2],
    ['Up moves to the tab before, as Left does', 'ArrowUp', 2, 1],
    ['Home goes to the first tab', 'Home', 2, 0],
    ['End goes to the last tab', 'End', 1, 3],
    ['a key that does not move between tabs is not handled', 'PageDown', 1, null],
];

for (const [rule, key, from, expected] of rows) {
    it(rule, () => {
        assert.equal(tabAfterKey(key, from, 4), expected);
    });
}
