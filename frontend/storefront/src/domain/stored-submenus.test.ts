/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Submenus received on one page are reused by the next page of the same tab for five minutes, and only for the
 * same key: another customer group, or another version of the menu, has a key of its own.
 */
import assert from 'node:assert/strict';
import { it } from 'node:test';
import { readStored, storedValue } from './stored-submenus.ts';

const HTML = '<div data-mm-for="p1"><a href="/bags.html">Bags</a></div>';
const STORED_AT = 1_000_000;

it('reuses submenus stored less than five minutes ago under the same key', () => {
    assert.equal(readStored(storedValue('k1', STORED_AT, HTML), 'k1', STORED_AT + 299_999), HTML);
});

it('asks again once five minutes have passed', () => {
    assert.equal(readStored(storedValue('k1', STORED_AT, HTML), 'k1', STORED_AT + 300_000), null);
});

it('asks again for another key', () => {
    assert.equal(readStored(storedValue('k1', STORED_AT, HTML), 'k2', STORED_AT + 1_000), null);
});

it('ignores a stored value it cannot read', () => {
    for (const raw of [null, 'not json', '{"key":"k1","at":"1000000","html":"x"}']) {
        assert.equal(readStored(raw, 'k1', STORED_AT + 1_000), null, String(raw));
    }
});
