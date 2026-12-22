/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Below the width at which the menu becomes a bar it is a drawer, a dialog over the page: a button of the page opens
 * it and moves the focus into it, and it closes on its own close button, on Escape and on that button, never by
 * itself; a submenu either becomes a screen of its own with a way back, or unfolds in place, one of a level at a
 * time; and crossing that width starts over with everything closed.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { fakeMenu } from '../../test/menu-fakes.ts';

const BAGS = 'mm-main-menu-p-i_bags';
const BELTS = 'mm-main-menu-p-i_belts';
const SHOES = 'mm-main-menu-p-i_shoes';

const narrow = { isBar: false } as const;

describe('the drawer', () => {
    it('is opened by a button of the page with the focus moved into it, and closed by a second press', () => {
        const menu = fakeMenu({}, narrow);

        menu.intents.toggleDrawer();
        assert.equal(menu.view.drawerOpen, true);
        menu.intents.toggleDrawer();

        assert.equal(menu.view.drawerOpen, false);
        assert.deepEqual(menu.view.focused, ['drawer']);
    });

    it('folds everything opened in it when it closes', () => {
        const menu = fakeMenu({}, narrow);
        menu.intents.toggleDrawer();
        menu.intents.control(BAGS, []);

        menu.intents.toggleDrawer();

        assert.deepEqual(menu.view.open, []);
    });

    it('is closed by its own close button, which gives the focus back to what opened it', () => {
        const menu = fakeMenu({}, narrow);
        menu.intents.toggleDrawer();

        menu.intents.closeDrawer();

        assert.equal(menu.view.drawerOpen, false);
        assert.deepEqual(menu.view.focused, ['drawer', 'opener']);
    });

    it('is closed by Escape, which gives the focus back only when it was inside', () => {
        const menu = fakeMenu({}, narrow);
        menu.intents.toggleDrawer();
        menu.intents.escape(true);
        const fromInside = [...menu.view.focused];
        menu.intents.toggleDrawer();

        menu.intents.escape(false);

        assert.equal(menu.view.drawerOpen, false);
        assert.deepEqual([fromInside, menu.view.focused.slice(fromInside.length)], [['drawer', 'opener'], ['drawer']]);
    });

    it('stays open when something outside it is clicked or takes the focus', () => {
        const menu = fakeMenu({}, narrow);
        menu.intents.toggleDrawer();

        menu.intents.outside();

        assert.equal(menu.view.drawerOpen, true);
    });

    it('opened by the page and not by a person, leaves the focus where it is', () => {
        const menu = fakeMenu({}, narrow);

        menu.intents.setDrawer(true);

        assert.equal(menu.view.drawerOpen, true);
        assert.deepEqual(menu.view.focused, []);
    });

    it('does not open while the menu is a bar', () => {
        const menu = fakeMenu();

        menu.intents.setDrawer(true);

        assert.equal(menu.view.drawerOpen, false);
    });

    it('closes with every submenu when the screen widens to the bar', () => {
        const menu = fakeMenu({}, narrow);
        menu.intents.toggleDrawer();
        menu.intents.control(BAGS, []);

        menu.intents.screen(true);

        assert.equal(menu.view.drawerOpen, false);
        assert.deepEqual(menu.view.open, []);
        assert.equal(menu.view.screen, null);
    });

    it('has rows that open their submenu whole, which the items of a bar do not', () => {
        const menu = fakeMenu({}, narrow);
        const inTheDrawer = menu.view.wholeRows;

        menu.intents.screen(true);
        const onTheBar = menu.view.wholeRows;
        menu.intents.screen(false);

        assert.deepEqual([inTheDrawer, onTheBar, menu.view.wholeRows], [true, false, true]);
    });

    it('leaves the rows as links once the menu is stopped', () => {
        const menu = fakeMenu({}, narrow);
        const started = menu.view.wholeRows;

        menu.intents.stop();

        assert.deepEqual([started, menu.view.wholeRows], [true, false]);
    });
});

describe('a submenu that slides to its own screen', () => {
    it('becomes the current screen, with the focus on its way back, and a nested one the next screen', () => {
        const menu = fakeMenu({ phone: 'drill' }, narrow);

        menu.intents.control(BAGS, []);
        assert.equal(menu.view.screen, BAGS);
        menu.intents.control(BELTS, [BAGS]);

        assert.equal(menu.view.screen, BELTS);
        assert.deepEqual(menu.view.open, [BAGS, BELTS]);
        assert.deepEqual(menu.view.focused, [`screen:${BAGS}`, `screen:${BELTS}`]);
    });

    it('goes one screen back, giving the focus to the control it came from, and from the first screen back to the list', () => {
        const menu = fakeMenu({ phone: 'drill' }, narrow);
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
    it('folds the one of its level that was unfolded, and its row stays in sight', () => {
        const menu = fakeMenu({ phone: 'accordion' }, narrow);

        menu.intents.control(BAGS, []);
        menu.intents.control(SHOES, []);

        assert.deepEqual(menu.view.open, [SHOES]);
        assert.equal(menu.view.screen, null);
        assert.deepEqual(menu.view.keptInSight, [BAGS, SHOES]);
    });
});
