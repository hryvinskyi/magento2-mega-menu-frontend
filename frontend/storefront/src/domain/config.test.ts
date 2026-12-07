/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The menu's config arrives as text the page printed: whatever it holds, the menu starts, with the defaults
 * standing in for a value that is missing or wrong, and submenus are loaded only from an address it really names.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { parseConfig, parsePhoneBehaviour, parseTrigger } from './config.ts';

describe('the menu config', () => {
    it('takes the hover delay, the width the bar starts at and the submenus address the page printed', () => {
        const config = parseConfig('{"hoverDelay":200,"barFrom":1024,"submenus":{"url":"/mega-menu/submenus?m=1","key":"a1"}}');

        assert.deepEqual(config, {
            hoverDelay: 200,
            barFrom: 1024,
            submenus: { url: '/mega-menu/submenus?m=1', key: 'a1' },
        });
    });

    it('starts with the defaults and loads no submenus when the config is missing or is not JSON', () => {
        for (const text of [null, '{"hoverDelay":']) {
            assert.deepEqual(parseConfig(text), { hoverDelay: 150, barFrom: 768, submenus: null }, String(text));
        }
    });

    it('waits the default 150 ms when the hover delay is negative or is not a number', () => {
        for (const delay of ['-5', '"150"']) {
            assert.equal(parseConfig(`{"hoverDelay":${delay},"barFrom":1024,"submenus":null}`).hoverDelay, 150, delay);
        }
    });

    it('loads no submenus when their address lacks its url or its key', () => {
        assert.equal(parseConfig('{"hoverDelay":150,"barFrom":768,"submenus":{"url":"/x"}}').submenus, null);
    });
});

describe('the attributes of the menu', () => {
    it('opens submenus on click only when the menu says click, and on hover otherwise', () => {
        assert.equal(parseTrigger('click'), 'click');
        assert.equal(parseTrigger('press'), 'hover');
    });

    it('unfolds submenus in place on a phone only when the menu says accordion, and drills down otherwise', () => {
        assert.equal(parsePhoneBehaviour('accordion'), 'accordion');
        assert.equal(parsePhoneBehaviour(undefined), 'drill');
    });
});
