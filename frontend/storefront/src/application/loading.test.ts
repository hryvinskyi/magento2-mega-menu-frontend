/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Submenus that are not in the page: they are asked for once, on the first sign that the visitor heads for the
 * menu or when the browser is idle; a submenu asked for before they arrive opens when they do; a failed request is
 * asked again on the next sign; and what arrived serves the next pages of the tab for five minutes.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { fakeMenu, FakeStore, SUBMENUS } from '../../test/menu-fakes.ts';
import type { FakeMenu } from '../../test/menu-fakes.ts';

const BAGS = 'mm-main-menu-p-i_bags';
const ANSWER = `<div data-mm-for="${BAGS}"><a href="/bags/totes.html">Totes</a></div>`;

const triggers: readonly (readonly [string, boolean, (menu: FakeMenu) => void])[] = [
    ['the pointer enters the bar', true, (menu) => menu.intents.pointerOver(undefined, true)],
    ['the focus enters the menu', true, (menu) => menu.intents.focusIn()],
    ['the menu button opens the drawer', false, (menu) => menu.intents.burger()],
    ['the theme opens its own drawer', false, (menu) => menu.intents.setDrawer(true)],
    ['the browser is idle after the page loaded', true, (menu) => menu.scheduler.becomeIdle()],
    ['another script asks for them', true, (menu) => menu.intents.load()],
];

describe('submenus that are not in the page', () => {
    for (const [trigger, isBar, act] of triggers) {
        it(`are asked for once when ${trigger}, whatever happens next`, () => {
            const menu = fakeMenu({ submenus: SUBMENUS }, { isBar });

            act(menu);
            menu.intents.focusIn();
            menu.intents.load();

            assert.deepEqual(menu.source.requests.map((request) => request.url), [SUBMENUS.url]);
        });
    }

    it('are moved into the page when they arrive, the current page marked among them, and handed once to the hook', async () => {
        const menu = fakeMenu({ submenus: SUBMENUS });
        const marksAtStart = menu.view.pageMarks;
        menu.intents.focusIn();
        assert.equal(menu.view.loadingShown, true);

        await menu.source.requests[0]?.answer(ANSWER);
        menu.intents.focusIn();

        assert.equal(menu.view.loadingShown, false);
        assert.deepEqual(menu.view.inserted, [ANSWER]);
        assert.equal(menu.view.pageMarks, marksAtStart + 1);
        assert.deepEqual(menu.inserted, [[`panel filled from ${ANSWER}`]]);
        assert.equal(menu.source.requests.length, 1);
    });

    it('open a submenu whose control was used before they arrived once they arrive', async () => {
        const menu = fakeMenu({ submenus: SUBMENUS });

        menu.intents.control(BAGS, []);
        assert.deepEqual(menu.view.open, []);
        await menu.source.requests[0]?.answer(ANSWER);

        assert.deepEqual(menu.view.open, [BAGS]);
    });

    it('open nothing on arrival when the control was pressed again before they arrived', async () => {
        const menu = fakeMenu({ submenus: SUBMENUS });

        menu.intents.control(BAGS, []);
        menu.intents.control(BAGS, []);
        await menu.source.requests[0]?.answer(ANSWER);

        assert.deepEqual(menu.view.open, []);
    });

    it('are asked for again on the next sign after a request failed, once for that sign', async () => {
        const menu = fakeMenu({ submenus: SUBMENUS });
        menu.intents.focusIn();

        await menu.source.requests[0]?.fail();
        assert.equal(menu.view.loadingShown, false);
        menu.intents.focusIn();
        menu.intents.focusIn();

        assert.equal(menu.source.requests.length, 2);
    });

    it('do not open a submenu asked for before a request that failed', async () => {
        const menu = fakeMenu({ submenus: SUBMENUS });
        menu.intents.control(BAGS, []);
        await menu.source.requests[0]?.fail();

        menu.intents.focusIn();
        await menu.source.requests[1]?.answer(ANSWER);

        assert.deepEqual(menu.view.open, []);
    });

    it('stop being asked for when the menu stops, and nothing arrives after that', async () => {
        const menu = fakeMenu({ submenus: SUBMENUS });
        menu.intents.focusIn();

        menu.intents.stop();
        await menu.source.requests[0]?.answer(ANSWER);
        menu.scheduler.becomeIdle();

        assert.equal(menu.source.requests[0]?.cancelled, true);
        assert.deepEqual(menu.view.inserted, []);
        assert.equal(menu.source.requests.length, 1);
    });

    it('are never asked for when they are written with the page, and a control opens its submenu at once', () => {
        const menu = fakeMenu({ submenus: null });

        menu.intents.focusIn();
        menu.scheduler.becomeIdle();
        menu.intents.control(BAGS, []);

        assert.equal(menu.source.requests.length, 0);
        assert.deepEqual(menu.view.open, [BAGS]);
    });
});

describe('submenus received on an earlier page of the tab', () => {
    /** The first page of the tab receives the submenus; a later page shares its store and its clock. */
    async function received(): Promise<{ store: FakeStore; clock: { now: number } }> {
        const first = fakeMenu({ submenus: SUBMENUS });
        first.intents.focusIn();
        await first.source.requests[0]?.answer(ANSWER);
        return { store: first.store, clock: first.clock };
    }

    it('are reused by a page viewed within five minutes, without asking for them', async () => {
        const shared = await received();
        shared.clock.now += 299_999;
        const later = fakeMenu({ submenus: SUBMENUS }, {}, shared);

        later.intents.focusIn();

        assert.equal(later.source.requests.length, 0);
        assert.deepEqual(later.view.inserted, [ANSWER]);
        assert.equal(later.inserted.length, 1);
    });

    it('are asked for again by a page viewed five minutes later', async () => {
        const shared = await received();
        shared.clock.now += 300_000;
        const later = fakeMenu({ submenus: SUBMENUS }, {}, shared);

        later.intents.focusIn();

        assert.equal(later.source.requests.length, 1);
    });

    it('are asked for again by a page whose submenus have another key, as for another customer group', async () => {
        const shared = await received();
        const later = fakeMenu({ submenus: { url: SUBMENUS.url, key: 'k2' } }, {}, shared);

        later.intents.focusIn();

        assert.equal(later.source.requests.length, 1);
    });
});
