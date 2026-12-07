/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Below the width at which the menu becomes a bar it is a drawer: the menu button opens and closes it; a submenu
 * either becomes a screen of its own with a way back, or unfolds in place beside the others; and crossing that
 * width starts over with everything closed.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { fakeMenu } from '../../test/menu-fakes.ts';

const BAGS = 'mm-main-menu-p-i_bags';
const BELTS = 'mm-main-menu-p-i_belts';
const SHOES = 'mm-main-menu-p-i_shoes';

const narrow = { isBar: false } as const;

describe('the drawer', () => {
    it('is opened by the menu button and closed by a second press', () => {
        const menu = fakeMenu({}, narrow);

        menu.intents.burger();
        assert.equal(menu.view.drawerOpen, true);
        menu.intents.burger();

        assert.equal(menu.view.drawerOpen, false);
    });

    it('folds everything opened in it when it closes', () => {
        const menu = fakeMenu({}, narrow);
        menu.intents.burger();
        menu.intents.control(BAGS, []);

        menu.intents.burger();

        assert.deepEqual(menu.view.open, []);
    });

    it('is closed by Escape, which puts the focus on the menu button', () => {
        const menu = fakeMenu({}, narrow);
        menu.intents.burger();

        menu.intents.escape(true);

        assert.equal(menu.view.drawerOpen, false);
        assert.deepEqual(menu.view.focused, ['burger']);
    });

    it('is left to the theme that brings it: neither Escape nor a click outside closes it', () => {
        const menu = fakeMenu({ ownDrawer: false }, narrow);
        menu.intents.setDrawer(true);

        menu.intents.escape(true);
        menu.intents.outside();

        assert.equal(menu.view.drawerOpen, true);
    });

    it('closes with every submenu when the screen widens to the bar', () => {
        const menu = fakeMenu({}, narrow);
        menu.intents.burger();
        menu.intents.control(BAGS, []);

        menu.intents.screen(true);

        assert.equal(menu.view.drawerOpen, false);
        assert.deepEqual(menu.view.open, []);
        assert.equal(menu.view.screen, null);
    });
});

describe('a submenu that slides to its own screen', () => {
    it('becomes the current screen, with the focus on its way back, and a nested one the next screen', () => {
        const menu = fakeMenu({ phone: 'drill' }, narrow);
        menu.intents.burger();

        menu.intents.control(BAGS, []);
        assert.equal(menu.view.screen, BAGS);
        menu.intents.control(BELTS, [BAGS]);

        assert.equal(menu.view.screen, BELTS);
        assert.deepEqual(menu.view.open, [BAGS, BELTS]);
        assert.deepEqual(menu.view.focused, [`screen:${BAGS}`, `screen:${BELTS}`]);
    });

    it('goes one screen back, giving the focus to the control it came from, and from the first screen back to the list', () => {
        const menu = fakeMenu({ phone: 'drill' }, narrow);
        menu.intents.burger();
        menu.intents.control(BAGS, []);
        menu.intents.control(BELTS, [BAGS]);

        menu.intents.back(BELTS);
        assert.equal(menu.view.screen, BAGS);
        assert.equal(menu.view.focused.at(-1), `control:${BELTS}`);
        menu.intents.back(BAGS);

        assert.equal(menu.view.screen, null);
        assert.deepEqual(menu.view.open, []);
    });
});

describe('a submenu that opens in place', () => {
    it('unfolds beside the others, and folding one leaves the other unfolded', () => {
        const menu = fakeMenu({ phone: 'accordion' }, narrow);
        menu.intents.burger();

        menu.intents.control(BAGS, []);
        menu.intents.control(SHOES, []);
        assert.deepEqual([...menu.view.open].sort(), [BAGS, SHOES]);
        assert.equal(menu.view.screen, null);
        menu.intents.control(BAGS, []);

        assert.deepEqual(menu.view.open, [SHOES]);
    });
});
