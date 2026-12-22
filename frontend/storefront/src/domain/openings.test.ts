/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What a page tells the shop of the submenus its visitor opened: how often each was opened and how often an opening
 * led to a click inside it, told once, with the bar and the drawer apart.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { openingCounter, openingMessage } from './openings.ts';

const panel = 'b'.repeat(40);
const onBar = (top: string) => ({ top, panel, phone: false });
const inDrawer = (top: string) => ({ top, panel, phone: true });

describe('the openings a page counts', () => {
    it('are added up for each item, those of the bar apart from those of the drawer', () => {
        const counter = openingCounter();

        counter.opened(onBar('i_bags'));
        counter.opened(onBar('i_gifts'));
        counter.opened(onBar('i_bags'));
        counter.opened(inDrawer('i_bags'));

        assert.deepEqual(counter.take(), [
            { panel, phone: false, openings: { i_bags: [2, 0], i_gifts: [1, 0] } },
            { panel, phone: true, openings: { i_bags: [1, 0] } },
        ]);
    });

    it('are followed once each, by a click inside the submenu that was opened, on the screen it was opened on', () => {
        const counter = openingCounter();

        counter.followed('i_bags');
        counter.opened(onBar('i_bags'));
        counter.opened(inDrawer('i_gifts'));
        counter.followed('i_bags');
        counter.followed('i_bags');
        counter.followed('i_gifts');
        counter.opened(onBar('i_bags'));
        counter.followed('i_bags');

        assert.deepEqual(counter.take(), [
            { panel, phone: false, openings: { i_bags: [2, 2] } },
            { panel, phone: true, openings: { i_gifts: [1, 1] } },
        ]);
    });

    it('are told once, and a click that follows one already told comes alone', () => {
        const counter = openingCounter();
        counter.opened(onBar('i_bags'));

        const told = [counter.take(), counter.take()];
        counter.followed('i_bags');
        told.push(counter.take());

        assert.deepEqual(told, [
            [{ panel, phone: false, openings: { i_bags: [1, 0] } }],
            [],
            [{ panel, phone: false, openings: { i_bags: [0, 1] } }],
        ]);
    });

    it('leave nothing behind when they are dropped, so a later click inside follows no opening', () => {
        const counter = openingCounter();
        counter.opened(onBar('i_bags'));

        counter.drop();
        counter.followed('i_bags');

        assert.deepEqual(counter.take(), []);
    });
});

it('a message holds the first items that fit the 4096 bytes the shop accepts', () => {
    const page = { menu: 8, store: 2, bar: 'a'.repeat(40) };
    const keys = Array.from({ length: 60 }, (_, at) => `i_${String(at).padStart(2, '0')}${'x'.repeat(86)}`);
    const openings = Object.fromEntries(keys.map((key) => [key, [1, 0] as const]));

    const message = openingMessage(page, { panel, phone: false, openings });

    const size = JSON.stringify(message).length;
    const sent = Object.keys(message.openings);
    assert.deepEqual(sent, keys.slice(0, sent.length));
    assert.ok(size <= 4096 && size + JSON.stringify({ [keys[0] ?? '']: [1, 0] }).length > 4096, `${size} bytes`);
});
