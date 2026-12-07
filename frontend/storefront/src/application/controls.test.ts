/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The controls of the bar, as a keyboard or a click uses them: a control opens and closes its submenu, one submenu
 * of the bar is open at a time, Escape closes the innermost open one and gives the focus back to its control, and
 * anything done outside the menu closes it.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { fakeMenu } from '../../test/menu-fakes.ts';

const BAGS = 'mm-main-menu-p-i_bags';
const BELTS = 'mm-main-menu-p-i_belts';
const SHOES = 'mm-main-menu-p-i_shoes';

describe('the controls of the bar', () => {
    it('open their submenu, and a second press closes it', () => {
        const menu = fakeMenu();

        menu.intents.control(BAGS, []);
        assert.deepEqual(menu.view.open, [BAGS]);
        menu.intents.control(BAGS, []);

        assert.deepEqual(menu.view.open, []);
    });

    it('close the submenu that was open when they open another one of the bar', () => {
        const menu = fakeMenu();

        menu.intents.control(BAGS, []);
        menu.intents.control(SHOES, []);

        assert.deepEqual(menu.view.open, [SHOES]);
    });

    it('open a nested submenu inside the one that holds it', () => {
        const menu = fakeMenu();

        menu.intents.control(BAGS, []);
        menu.intents.control(BELTS, [BAGS]);

        assert.deepEqual(menu.view.open, [BAGS, BELTS]);
    });
});

describe('Escape', () => {
    it('closes the open submenu and puts the focus on its control', () => {
        const menu = fakeMenu();
        menu.intents.control(BAGS, []);

        menu.intents.escape(true);

        assert.deepEqual(menu.view.open, []);
        assert.deepEqual(menu.view.focused, [`control:${BAGS}`]);
    });

    it('closes the innermost open submenu first', () => {
        const menu = fakeMenu();
        menu.intents.control(BAGS, []);
        menu.intents.control(BELTS, [BAGS]);

        menu.intents.escape(true);

        assert.deepEqual(menu.view.open, [BAGS]);
        assert.deepEqual(menu.view.focused, [`control:${BELTS}`]);
    });

    it('leaves the focus where it is when it was outside the menu', () => {
        const menu = fakeMenu();
        menu.intents.control(BAGS, []);

        menu.intents.escape(false);

        assert.deepEqual(menu.view.open, []);
        assert.deepEqual(menu.view.focused, []);
    });
});

describe('outside the menu', () => {
    it('a click or the focus closes the open submenu', () => {
        const menu = fakeMenu();
        menu.intents.control(BAGS, []);
        menu.intents.control(BELTS, [BAGS]);

        menu.intents.outside();

        assert.deepEqual(menu.view.open, []);
    });
});
